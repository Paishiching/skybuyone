<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Product stock is stored in two places in this project:
 *  - product_variants.stock_quantity (used by product detail / cart)
 *  - products.stock_quantity (older simple products)
 *
 * This service keeps both in sync when an order is placed, completed,
 * cancelled or returned. It is idempotent, so repeated status updates
 * never deduct or restore stock twice.
 */
class StockService
{
    private const REASON_PREFIX = 'order-stock:';

    private const RELEASED_STATUSES = ['cancelled', 'returned'];

    /**
     * Call when an order status changes. Cancelled/returned orders release
     * stock; moving back to an active status reserves it again.
     */
    public function syncStatus(Order $order, ?string $oldStatus, string $newStatus): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $wasReleased = in_array($oldStatus, self::RELEASED_STATUSES, true);
        $isReleased  = in_array($newStatus, self::RELEASED_STATUSES, true);

        if ($isReleased && ! $wasReleased) {
            $this->release($order);

            return;
        }

        if (! $isReleased && $wasReleased) {
            $this->apply($order);
        }
    }

    /** Deduct stock for every line of an order (safe to call more than once). */
    public function apply(Order $order): void
    {
        if ($this->netReserved((int) $order->id) > 0) {
            return;
        }

        $order->loadMissing('orderItems');
        if ($order->orderItems->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($order) {
            foreach ($order->orderItems as $item) {
                $this->changeLine(
                    (int) $item->product_id,
                    $item->product_variant_id ?: ($item->variant_id ?? null),
                    max(1, (int) $item->quantity),
                    (int) $order->id,
                    'out',
                    'sale'
                );
            }
        });
    }

    /** Restore stock when an order is cancelled or returned. */
    public function release(Order $order): void
    {
        if ($this->netReserved((int) $order->id) <= 0) {
            return;
        }

        $order->loadMissing('orderItems');
        if ($order->orderItems->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($order) {
            foreach ($order->orderItems as $item) {
                $this->changeLine(
                    (int) $item->product_id,
                    $item->product_variant_id ?: ($item->variant_id ?? null),
                    max(1, (int) $item->quantity),
                    (int) $order->id,
                    'in',
                    'restock'
                );
            }
        });
    }

    protected function changeLine(
        int $productId,
        ?int $variantId,
        int $quantity,
        int $orderId,
        string $type,
        string $reason
    ): void {
        $variant = null;

        if ($variantId) {
            $variant = ProductVariant::where('id', $variantId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();
        }

        if (! $variant) {
            // Older orders/items may not store a variant. Use the product's
            // default (or first) variant so the detail page stock changes too.
            $variant = ProductVariant::where('product_id', $productId)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
        }

        if ($variant) {
            $adjustment = $type === 'out'
                ? -min($quantity, max(0, (int) $variant->stock_quantity))
                : $quantity;

            if ($adjustment !== 0) {
                $variant->increment('stock_quantity', $adjustment);
            }
        }

        $product = Product::whereKey($productId)->lockForUpdate()->first();
        if ($product) {
            $adjustment = $type === 'out'
                ? -min($quantity, max(0, (int) $product->stock_quantity))
                : $quantity;

            if ($adjustment !== 0) {
                $product->increment('stock_quantity', $adjustment);
            }
        }

        StockMovement::create([
            'product_id' => $productId,
            'variant_id' => $variant?->id,
            'type'       => $type,
            'quantity'   => $quantity,
            'reason'     => self::REASON_PREFIX . $orderId . ':' . $reason,
        ]);
    }

    /**
     * Net stock currently reserved by this order. Out movements minus
     * restock movements. Zero means the order has no active stock impact.
     */
    protected function netReserved(int $orderId): int
    {
        $net = StockMovement::query()
            ->where('reason', 'like', self::REASON_PREFIX . $orderId . ':%')
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN quantity WHEN type = 'in' THEN -quantity ELSE 0 END) as net")
            ->value('net');

        return (int) ($net ?? 0);
    }
}
