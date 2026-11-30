<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class ProductStockFlowTest extends TestCase
{
    public function test_order_reserves_stock_and_cancellation_restores_it(): void
    {
        DB::beginTransaction();

        try {
            $product = Product::create([
                'name'           => 'Stock Flow Test ' . Str::random(5),
                'slug'           => 'stock-flow-' . Str::lower(Str::random(8)),
                'price'          => 1000,
                'stock_quantity' => 50,
                'product_type'   => 'vendor',
                'status'         => 'published',
            ]);

            $variant = $product->productVariants()->create([
                'unit_type'      => 'piece',
                'unit_value'     => 1,
                'price'          => 1000,
                'stock_quantity' => 50,
            ]);

            $order = Order::create([
                'order_number' => 'TEST-' . Str::upper(Str::random(6)),
                'phone'        => '01700000000',
                'subtotal'     => 2000,
                'total'        => 2000,
                'status'       => 'pending',
            ]);

            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $product->id,
                'quantity'     => 2,
                'unit_price'   => 1000,
                'total_price'  => 2000,
            ]);

            app(StockService::class)->apply($order);

            $this->assertSame(48, (int) $variant->fresh()->stock_quantity);
            $this->assertSame(48, (int) $product->fresh()->stock_quantity);
            $this->assertSame(48, $product->fresh()->available_stock);

            // Delivery/completed must keep the reduced stock.
            $order->update(['status' => 'completed']);
            $this->assertSame(48, $product->fresh()->available_stock);

            // Cancel restores the original 50.
            $order->update(['status' => 'cancelled']);
            $this->assertSame(50, $product->fresh()->available_stock);

            // Reopening reserves stock again, and repeat calls are idempotent.
            $order->update(['status' => 'processing']);
            app(StockService::class)->apply($order->fresh());
            $this->assertSame(48, $product->fresh()->available_stock);
        } finally {
            DB::rollBack();
        }
    }

    public function test_product_level_stock_is_visible_to_cart_and_frontend(): void
    {
        DB::beginTransaction();

        try {
            $product = Product::create([
                'name'           => 'Product Level Stock ' . Str::random(5),
                'slug'           => 'product-stock-' . Str::lower(Str::random(8)),
                'price'          => 500,
                'stock_quantity' => 7,
                'product_type'   => 'vendor',
                'status'         => 'published',
            ]);

            $this->assertSame(7, $product->fresh()->available_stock);

            $method = new ReflectionMethod(CartService::class, 'resolvePriceAndStock');
            $method->setAccessible(true);
            [, $stock] = $method->invoke(app(CartService::class), $product->fresh(), null);
            $this->assertSame(7, $stock);

            $html = view('frontend.products.show', [
                'product'              => $product->fresh()->load([
                    'productImages', 'colorValues', 'sizeValues', 'productVariants',
                    'productSpecifications', 'productEmiPlans', 'questions', 'reviews',
                    'offerImages', 'primaryImage', 'category', 'subCategory', 'brand', 'vendor',
                ]),
                'relatedProducts'      => collect(),
                'sameCategoryProducts' => collect(),
                'embedPreview'         => true,
                'errors'               => (new \Illuminate\Support\ViewErrorBag())->put(
                    'default',
                    new \Illuminate\Support\MessageBag()
                ),
            ])->render();

            $this->assertStringContainsString('7 available', $html);
            $this->assertStringContainsString('In Stock', $html);
        } finally {
            DB::rollBack();
        }
    }
}
