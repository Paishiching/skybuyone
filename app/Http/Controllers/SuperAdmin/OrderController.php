<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\Couriers\CourierManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isSuperadmin = $user->hasRole('superadmin');
        $query = Order::query()
            ->with(['shippingAddress', 'createdBy', 'orderItems.product', 'orderNotes.createdBy'])
            ->withCount('orderItems');

        if ($info = trim((string) $request->input('info'))) {
            $query->where(function ($q) use ($info) {
                $q->where('name', 'like', "%{$info}%")
                    ->orWhere('phone', 'like', "%{$info}%")
                    ->orWhere('email', 'like', "%{$info}%")
                    ->orWhereHas('shippingAddress', fn ($address) => $address
                        ->where('address_line1', 'like', "%{$info}%")
                        ->orWhere('address_line2', 'like', "%{$info}%")
                        ->orWhere('city', 'like', "%{$info}%"))
                    ->orWhereHas('orderItems.product', fn ($product) => $product->where('name', 'like', "%{$info}%"));
            });
        }

        if ($code = trim((string) $request->input('code'))) {
            $query->where(function ($orders) use ($code) {
                $orders->where('order_number', 'like', "%{$code}%");
                if (preg_match('/^BD-ORD-(\d+)$/i', $code, $matches)) {
                    $orders->orWhereKey((int) $matches[1]);
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $staffId = $isSuperadmin ? $request->input('staff') : null;
        $activity = $isSuperadmin ? $request->input('activity') : '';
        $activityStatuses = ['confirmed' => 'processing', 'completed' => 'completed'];
        if (! array_key_exists($activity, $activityStatuses)) {
            $activity = '';
        }

        // Status history records the user who confirmed/completed each order.
        if ($activity) {
            $query->whereHas('orderNotes', function ($notes) use ($staffId, $activityStatuses, $activity) {
                if ($staffId) {
                    $notes->where('created_by', $staffId);
                }
                $notes->where('note', 'like', '% to ' . $activityStatuses[$activity] . '%');
            });
        } elseif ($staffId) {
            $query->where(function ($q) use ($staffId) {
                $q->where('created_by', $staffId)
                    ->orWhereHas('orderNotes', fn ($notes) => $notes->where('created_by', $staffId));
            });
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        $staff = collect();
        $staffActivityCounts = collect();
        if ($isSuperadmin) {
            $staff = User::query()
                ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'superadmin'))
                ->where(function ($users) {
                    $users->whereHas('createdOrders')
                        ->orWhereHas('orderNotes', fn ($notes) => $notes->where('note', 'like', '%Status changed from%'));
                })
                ->orderBy('name')
                ->get(['id', 'name']);

            $staffActivityCounts = OrderNote::query()
                ->select('created_by')
                ->selectRaw("COUNT(DISTINCT CASE WHEN note LIKE '% to processing%' THEN order_id END) as confirmed_orders")
                ->selectRaw("COUNT(DISTINCT CASE WHEN note LIKE '% to completed%' THEN order_id END) as completed_orders")
                ->whereNotNull('created_by')
                ->where(function ($notes) {
                    $notes->where('note', 'like', '% to processing%')
                        ->orWhere('note', 'like', '% to completed%');
                })
                ->groupBy('created_by')
                ->get()
                ->keyBy('created_by');
        }

        // Bulk e shudhu API courier
        $apiCouriers = Courier::where('status', true)
            ->where('driver', '!=', 'manual')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('superadmin.orders.index', compact('orders', 'apiCouriers', 'staff', 'staffActivityCounts', 'isSuperadmin', 'activity'));
    }

    public function show(Order $order)
    {
        $order->load([
            'customer',
            'shippingAddress',
            'shippingZone',
            'orderItems.product.productSpecifications',
            'orderItems.productVariant',
            'orderItems.vendor',
            'payments.paymentMethod',
            'payments.depositDetails',
            'shipments.courier',
            'orderNotes' => fn ($q) => $q->latest(),
            'orderNotes.createdBy',
        ]);

        $allowedStatuses = config('order.manual_update_statuses', ['pending', 'processing', 'completed', 'cancelled']);
        $couriers        = Courier::where('status', true)->orderBy('name')->get(['id', 'name', 'driver']);
        $shipment        = $order->shipments->sortByDesc('id')->first();

        return view('superadmin.orders.show', compact('order', 'allowedStatuses', 'couriers', 'shipment'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $allowed = config('order.manual_update_statuses', ['pending', 'processing', 'completed', 'cancelled']);

        $data = $request->validate([
            'status' => ['required', Rule::in($allowed)],
            'note'   => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'This status change is not allowed for the current order status.',
        ]);

        DB::transaction(function () use ($order, $data) {
            $old = $order->status;

            $order->update(['status' => $data['status']]);

            $text = "Status changed from {$old} to {$data['status']}.";
            if (! empty($data['note'])) {
                $text .= ' ' . $data['note'];
            }

            $this->addNote($order, $text);
        });

        return back()->with('success', 'Order status updated.');
    }

    public function updatePaymentStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(config('order.payment_statuses')))],
        ]);

        if ($order->payment_status === $data['payment_status']) {
            return back()->with('error', 'Payment is already in this status.');
        }

        DB::transaction(function () use ($order, $data) {
            $old = $order->payment_status;

            $order->update(['payment_status' => $data['payment_status']]);

            $this->addNote($order, "Payment status changed from {$old} to {$data['payment_status']}.");
        });

        return back()->with('success', 'Payment status updated.');
    }

    public function storeNote(Request $request, Order $order)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $this->addNote($order, $data['note']);

        return back()->with('success', 'Note added.');
    }

    public function destroy(Order $order)
    {
        if (! in_array($order->status, config('order.deletable', []), true)) {
            return back()->with('error', 'Only cancelled orders can be deleted.');
        }

        $label = '#' . ($order->order_number ?? $order->id);
        $order->delete();

        return redirect()->route('superadmin.orders.index')->with('success', "Order {$label} deleted.");
    }

    public function bulkDelete(Request $request)
    {
        $data = $request->validate([
            'order_ids'   => ['required', 'array', 'min:1', 'max:100'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ], [
            'order_ids.required' => 'Select at least one order.',
        ]);

        $deleted = 0;
        $skipped = [];

        foreach (Order::whereIn('id', $data['order_ids'])->get() as $order) {
            if (! in_array($order->status, config('order.deletable', []), true)) {
                $skipped[] = '#' . ($order->order_number ?? $order->id) . ": {$order->status} order cannot be deleted. Only cancelled orders can.";
                continue;
            }

            $order->delete();
            $deleted++;
        }

        $redirect = back();

        if ($deleted > 0) {
            $redirect->with('success', "{$deleted} order(s) deleted.");
        }

        if ($skipped) {
            $redirect->with('bulk_errors', $skipped);
        }

        return $redirect;
    }

    public function sendToCourier(Request $request, Order $order, CourierManager $couriers)
    {
        $data = $request->validate([
            'courier_id'      => ['required', Rule::exists('couriers', 'id')->where('status', true)],
            'cod_amount'      => ['required', 'numeric', 'min:0'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'note'            => ['nullable', 'string', 'max:500'],
        ]);

        if ($order->status !== 'processing') {
            return back()->with('error', 'Only orders in Processing status can be sent to a courier.');
        }

        if ($this->hasActiveShipment($order)) {
            return back()->with('error', 'This order is already sent to a courier.');
        }

        $courier = Courier::findOrFail($data['courier_id']);
        $order->load('shippingAddress');

        try {
            $this->book(
                $order,
                $courier,
                $couriers,
                (float) $data['cod_amount'],
                $data['note'] ?? null,
                $data['tracking_number'] ?? null
            );
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order sent to {$courier->name} and marked as shipped.");
    }

    /** List theke select kora order gulo ke ekshathe courier e pathay */
    public function bulkCourier(Request $request, CourierManager $couriers)
    {
        $data = $request->validate([
            'order_ids'   => ['required', 'array', 'min:1', 'max:20'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'courier_id'  => ['required', Rule::exists('couriers', 'id')->where('status', true)],
        ], [
            'order_ids.required' => 'Select at least one order.',
            'order_ids.max'      => 'You can send up to 20 orders at a time.',
        ]);

        $courier = Courier::findOrFail($data['courier_id']);

        if ($courier->driver === 'manual') {
            return back()->with('error', "{$courier->name} is a manual courier and needs a tracking number per order. Send those from each order page.");
        }

        set_time_limit(300);

        $orders  = Order::with('shippingAddress')->whereIn('id', $data['order_ids'])->get();
        $success = 0;
        $failed  = [];

        foreach ($orders as $order) {
            $label = '#' . ($order->order_number ?? $order->id);

            if ($order->status !== 'processing') {
                $failed[] = "{$label}: status is {$order->status}, must be Processing.";
                continue;
            }

            if ($this->hasActiveShipment($order)) {
                $failed[] = "{$label}: already sent to a courier.";
                continue;
            }

            $cod = $order->payment_status === 'paid' ? 0 : (float) $order->total;

            try {
                $this->book($order, $courier, $couriers, $cod, null, null);
                $success++;
            } catch (Throwable $e) {
                $failed[] = "{$label}: " . $e->getMessage();
            }
        }

        $redirect = back();

        if ($success > 0) {
            $redirect->with('success', "{$success} order(s) sent to {$courier->name} and marked as shipped.");
        }

        if ($failed) {
            $redirect->with('bulk_errors', $failed);
        }

        return $redirect;
    }

    /** Select kora order gulor status ekshathe change (shudhu allowed transition) */
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'order_ids'   => ['required', 'array', 'min:1', 'max:100'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'status'      => ['required', Rule::in(['processing', 'cancelled', 'completed'])],
        ], [
            'order_ids.required' => 'Select at least one order.',
        ]);

        $updated = 0;
        $skipped = [];

        foreach (Order::whereIn('id', $data['order_ids'])->get() as $order) {
            $label = '#' . ($order->order_number ?? $order->id);

            if (! in_array($data['status'], config('order.transitions.' . $order->status, []), true)) {
                $skipped[] = "{$label}: cannot change from {$order->status} to {$data['status']}.";
                continue;
            }

            DB::transaction(function () use ($order, $data) {
                $old = $order->status;
                $order->update(['status' => $data['status']]);
                $this->addNote($order, "Status changed from {$old} to {$data['status']} (bulk).");
            });

            $updated++;
        }

        $redirect = back();

        if ($updated > 0) {
            $redirect->with('success', "{$updated} order(s) updated to {$data['status']}.");
        }

        if ($skipped) {
            $redirect->with('bulk_errors', $skipped);
        }

        return $redirect;
    }

    public function syncCourier(Order $order, CourierManager $couriers)
    {
        $shipment = $order->shipments()->with('courier')->latest('id')->first();

        if (! $shipment || ! $shipment->courier) {
            return back()->with('error', 'No courier booking found for this order.');
        }

        try {
            $courierStatus = $couriers->driver($shipment->courier)->status($shipment);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($courierStatus === null) {
            return back()->with('error', "{$shipment->courier->name} has no auto-sync. Update the status manually.");
        }

        DB::transaction(function () use ($order, $shipment, $courierStatus) {
            $changed = $shipment->courier_status !== $courierStatus;

            $shipment->update([
                'courier_status' => $courierStatus,
                'last_synced_at' => now(),
            ]);

            if (! $changed) {
                return;
            }

            $this->addNote($order, "Courier status: {$courierStatus}.");

            if (in_array($courierStatus, ['delivered', 'partial_delivered'], true) && $order->status === 'shipped') {
                $shipment->update(['status' => 'delivered', 'delivered_at' => now()]);
                $order->update(['status' => 'delivered']);
                $this->addNote($order, 'Order marked as delivered from courier status.');
            }
        });

        return back()->with('success', 'Courier status: ' . Str::headline($courierStatus));
    }

    public function invoice(Order $order)
    {
        $order->load([
            'shippingAddress',
            'orderItems.product.productSpecifications',
            'payments.paymentMethod',
            'payments.depositDetails',
        ]);

        $site = WebsiteSetting::current() ?? new WebsiteSetting();

        return view('superadmin.orders.invoice', compact('order', 'site'));
    }

    /* ---------------- helpers ---------------- */

    protected function hasActiveShipment(Order $order): bool
    {
        return $order->shipments()->whereNotIn('status', ['cancelled', 'returned'])->exists();
    }

    /**
     * Courier API call (transaction er baire), tarpor shipment save + status shipped.
     * API fail korle exception dey, order status change hoy na.
     */
    protected function book(
        Order $order,
        Courier $courier,
        CourierManager $couriers,
        float $cod,
        ?string $note,
        ?string $trackingNumber
    ): void {
        $result = $couriers->driver($courier)->book($order, $cod, $note, ['tracking_number' => $trackingNumber]);

        DB::transaction(function () use ($order, $courier, $cod, $result) {
            Shipment::create([
                'order_id'        => $order->id,
                'courier_id'      => $courier->id,
                'consignment_id'  => $result['consignment_id'] ?: null,
                'tracking_number' => $result['tracking_number'] ?? null,
                'cod_amount'      => $cod,
                'status'          => 'in_transit',
                'courier_status'  => $result['status'] ?? 'booked',
                'shipped_at'      => now(),
                'last_synced_at'  => now(),
            ]);

            $order->update(['status' => 'shipped']);

            $this->addNote(
                $order,
                "Sent to {$courier->name}. Tracking: " . ($result['tracking_number'] ?? 'n/a') . ", COD Tk. {$cod}."
            );
        });
    }

    protected function addNote(Order $order, string $text): void
    {
        OrderNote::create([
            'order_id'   => $order->id,
            'note'       => $text,
            'created_by' => auth()->id(),
        ]);
    }
}
