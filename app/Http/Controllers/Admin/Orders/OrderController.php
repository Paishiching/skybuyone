<?php

namespace App\Http\Controllers\Admin\Orders;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Models\Customer;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\Product;
use App\Models\ShippingAddress;
use App\Models\User;
use App\Models\VendorOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['customer.user', 'shippingAddress', 'createdBy', 'orderItems.product'])
            ->withCount('orderItems');

        if ($search = trim((string) $request->input('info'))) {
            $query->where(function ($orders) use ($search) {
                $orders->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('shippingAddress', fn ($address) => $address->where('address_line1', 'like', "%{$search}%")
                        ->orWhere('address_line2', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%"))
                    ->orWhereHas('orderItems.product', fn ($product) => $product->where('name', 'like', "%{$search}%"));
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
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->input('from'));
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->input('to'));
        if ($request->filled('staff')) $query->where('created_by', $request->input('staff'));

        $orders = $query->latest()->paginate(20)->withQueryString();
        $staff = User::query()->where(function ($users) {
            $users->whereHas('roles.permissions', fn ($permissions) => $permissions->whereIn('name', [
                'admin.orders.orders.index',
                'admin.orders.orders.create',
            ]))->orWhereHas('createdOrders');
        })->orderBy('name')->get(['id', 'name']);

        return view('admin.orders.index', compact('orders', 'staff'));
    }

    public function create()
    {
        $customers = Customer::with('user')->whereHas('user')->orderByDesc('id')->get();
        $products = Product::query()->where('status', 'published')->orderBy('name')->get(['id', 'name', 'sku', 'price', 'discount_price']);
        $districts  = CheckoutController::$districts;
        $postCodes  = CheckoutController::$postCodes;

        return view('admin.orders.create', compact('customers', 'products', 'districts', 'postCodes'));
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $subtotal = round(collect($data['items'])->sum(
            fn ($item) => (float) $item['unit_price'] * (int) $item['quantity']
        ), 2);

        try {
            $coupon = $this->findApplicableCoupon($data['code'], $subtotal);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Coupon applied successfully.',
            'code' => $coupon->code,
            'discount' => $this->couponDiscount($coupon, $subtotal),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'billing_address_line1' => ['nullable', 'string', 'max:255'],
            'billing_address_line2' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['nullable', 'string', 'max:100'],
            'billing_state' => ['nullable', 'string', 'max:100'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(config('order.initial_statuses', ['pending', 'processing']))],
            'source' => ['required', Rule::in(config('order.initial_sources', ['reference', 'website']))],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'extra_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'shipping' => ['nullable', 'array'],
            'shipping.recipient_name' => ['required_with:shipping.address_line1', 'nullable', 'string', 'max:150'],
            'shipping.phone' => ['required_with:shipping.address_line1', 'nullable', 'string', 'max:20'],
            'shipping.address_line1' => ['nullable', 'string', 'max:255'],
            'shipping.address_line2' => ['nullable', 'string', 'max:255'],
            'shipping.city' => ['nullable', 'string', 'max:100'],
            'shipping.state' => ['nullable', 'string', 'max:100'],
            'shipping.postal_code' => ['nullable', 'string', 'max:20'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        try {
            $order = DB::transaction(function () use ($validated, $request) {
            $products = Product::whereIn('id', collect($validated['items'])->pluck('product_id'))
                ->where('status', 'published')->get()->keyBy('id');
            abort_if($products->count() !== count($validated['items']), 422, 'One or more selected products are unavailable.');

            $subtotal = round(collect($validated['items'])->sum(fn ($item) => (float) $item['unit_price'] * (int) $item['quantity']), 2);
            $manualDiscount = (float) ($validated['discount'] ?? 0);
            $shippingCost = (float) ($validated['shipping_cost'] ?? 0);
            $extraCharge = (float) ($validated['extra_charge'] ?? 0);
            $coupon = ! empty($validated['coupon_code'])
                ? $this->findApplicableCoupon($validated['coupon_code'], $subtotal, true)
                : null;
            $couponDiscount = $coupon ? $this->couponDiscount($coupon, $subtotal) : 0.0;
            $discount = $manualDiscount + $couponDiscount;
            abort_if($discount > $subtotal + $shippingCost + $extraCharge, 422, 'Discount cannot be greater than the order amount.');
            $shippingInput = $validated['shipping'] ?? [];
            if (empty(trim((string) ($shippingInput['address_line1'] ?? '')))) {
                $shippingInput = [
                    'recipient_name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'address_line1' => $validated['billing_address_line1'] ?? null,
                    'address_line2' => $validated['billing_address_line2'] ?? null,
                    'city' => $validated['billing_city'] ?? null,
                    'state' => $validated['billing_state'] ?? null,
                    'postal_code' => $validated['billing_postal_code'] ?? null,
                ];
            }

            $shippingAddress = null;
            if (! empty(trim((string) ($shippingInput['address_line1'] ?? '')))) {
                $shippingAddress = ShippingAddress::create([
                    'customer_id' => $validated['customer_id'] ?? null,
                    ...$shippingInput,
                    'country' => 'Bangladesh',
                ]);
            }
            $order = Order::create([
                'order_number' => 'ORD-' . strtoupper(Str::random(10)),
                'customer_id' => $validated['customer_id'] ?? null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'billing_address_line1' => $validated['billing_address_line1'] ?? null,
                'billing_address_line2' => $validated['billing_address_line2'] ?? null,
                'billing_city' => $validated['billing_city'] ?? null,
                'billing_state' => $validated['billing_state'] ?? null,
                'billing_postal_code' => $validated['billing_postal_code'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shippingCost,
                'extra_charge' => $extraCharge,
                'tax' => 0,
                'total' => round($subtotal + $shippingCost + $extraCharge - $discount, 2),
                'status' => $validated['status'],
                'payment_status' => 'unpaid',
                'coupon_id' => $coupon?->id,
                'notes' => $validated['notes'] ?? null,
                'source' => $validated['source'],
                'created_by' => $request->user()->id,
                'shipping_address_id' => $shippingAddress?->id,
            ]);

            if ($order->status === 'processing') {
                OrderNote::create([
                    'order_id' => $order->id,
                    'note' => 'Order status set to processing on creation.',
                    'created_by' => $request->user()->id,
                ]);
            }

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'vendor_id' => $product->vendor_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $unitPrice * $quantity,
                ]);
            }

            $order->load('orderItems');
            foreach ($order->orderItems->whereNotNull('vendor_id')->groupBy('vendor_id') as $vendorId => $vendorItems) {
                VendorOrder::create([
                    'order_id' => $order->id,
                    'vendor_id' => $vendorId,
                    'subtotal' => $vendorItems->sum('total_price'),
                    'status' => 'pending',
                ]);
            }

            if ($coupon) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'order_id' => $order->id,
                ]);
            }

                return $order;
            });
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['coupon_code' => $exception->getMessage()]);
        }

        $indexRoute = $request->user()->hasRole('superadmin') ? 'superadmin.manual-orders.index' : 'admin.orders.orders.index';

        return redirect()->route($indexRoute)->with('success', 'Order '.$order->order_number.' created successfully.');
    }

    protected function findApplicableCoupon(string $code, float $subtotal, bool $lockForUpdate = false): Coupon
    {
        $query = Coupon::whereRaw('LOWER(code) = ?', [mb_strtolower(trim($code))])->live();
        $coupon = $lockForUpdate ? $query->lockForUpdate()->first() : $query->first();

        if (! $coupon) {
            throw new \InvalidArgumentException('Coupon code is invalid, inactive or expired.');
        }
        if ($coupon->min_order_amount && $subtotal < (float) $coupon->min_order_amount) {
            throw new \InvalidArgumentException('Minimum order amount for this coupon is ৳'.number_format((float) $coupon->min_order_amount, 2).'.');
        }
        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            throw new \InvalidArgumentException('This coupon has reached its usage limit.');
        }

        return $coupon;
    }

    protected function couponDiscount(Coupon $coupon, float $subtotal): float
    {
        $discount = $coupon->type === 'percentage'
            ? round($subtotal * ((float) $coupon->value / 100), 2)
            : (float) $coupon->value;

        return min($subtotal, $discount);
    }

    public function show(Order $order)
    {
        $order->load(['payments.depositDetails', 'orderItems.product.productSpecifications', 'orderItems.productVariant', 'shippingAddress', 'createdBy', 'shipments']);
        return view('admin.orders.show', compact('order'));
    }

    public function invoice(Order $order)
    {
        $order->load(['shippingAddress', 'orderItems.product.productSpecifications', 'orderItems.productVariant', 'payments', 'createdBy']);
        $site = \App\Models\WebsiteSetting::current() ?? new \App\Models\WebsiteSetting();

        return view('superadmin.orders.invoice', compact('order', 'site'));
    }

    public function edit(Order $order)
    {
        return view('admin.orders.edit', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            // TODO: add validation rules for Order
        ]);

        $order->update($validated);

        return redirect()->route('admin.orders.index')->with('success', 'Order updated successfully.');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted successfully.');
    }
}
