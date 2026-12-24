<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\PlaceOrderRequest;
use App\Models\Customer;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Coupon;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CheckoutController extends Controller
{
    protected CartService $cartService;
    protected OrderService $orderService;

    public function __construct(CartService $cartService, OrderService $orderService)
    {
        $this->cartService  = $cartService;
        $this->orderService = $orderService;
    }

    public static array $districts = [
        'Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur',
        'Chattogram','Chuadanga','Cox\'s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni',
        'Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokati','Jhenaidah',
        'Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat',
        'Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon',
        'Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna',
        'Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira',
        'Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon',
    ];

    /** City (district) wise postal code. Na pele user nije type korte parbe. */
    public static array $postCodes = [
        'Bagerhat' => '9300', 'Bandarban' => '4600', 'Barguna' => '8700', 'Barishal' => '8200',
        'Bhola' => '8300', 'Bogura' => '5800', 'Brahmanbaria' => '3400', 'Chandpur' => '3600',
        'Chattogram' => '4000', 'Chuadanga' => '7200', "Cox's Bazar" => '4700', 'Cumilla' => '3500',
        'Dhaka' => '1000', 'Dinajpur' => '5200', 'Faridpur' => '7800', 'Feni' => '3900',
        'Gaibandha' => '5700', 'Gazipur' => '1700', 'Gopalganj' => '8100', 'Habiganj' => '3300',
        'Jamalpur' => '2000', 'Jashore' => '7400', 'Jhalokati' => '8400', 'Jhenaidah' => '7300',
        'Joypurhat' => '5900', 'Khagrachhari' => '4900', 'Khulna' => '9000', 'Kishoreganj' => '2300',
        'Kurigram' => '5600', 'Kushtia' => '7000', 'Lakshmipur' => '3700', 'Lalmonirhat' => '5500',
        'Madaripur' => '7900', 'Magura' => '7500', 'Manikganj' => '1800', 'Meherpur' => '7100',
        'Moulvibazar' => '3200', 'Munshiganj' => '1520', 'Mymensingh' => '2200', 'Naogaon' => '6500',
        'Narail' => '7600', 'Narayanganj' => '1400', 'Narsingdi' => '1600', 'Natore' => '6400',
        'Netrokona' => '2400', 'Nilphamari' => '5300', 'Noakhali' => '3800', 'Pabna' => '6600',
        'Panchagarh' => '5000', 'Patuakhali' => '8600', 'Pirojpur' => '8500', 'Rajbari' => '7740',
        'Rajshahi' => '6000', 'Rangamati' => '4500', 'Rangpur' => '5400', 'Satkhira' => '9400',
        'Shariatpur' => '8000', 'Sherpur' => '2100', 'Sirajganj' => '6750', 'Sunamganj' => '3000',
        'Sylhet' => '3100', 'Tangail' => '1800', 'Thakurgaon' => '5100',
    ];

    public function index()
    {
        // Login/verify na thakle OTP login page e pathao; verify er por abar checkout e ashbe
        if (! Auth::check()) {
            session()->put('url.intended', route('checkout.index'));

            return redirect()->route('otp.login');
        }

        $newOrderCheckout = session('new_order_checkout');
        if ($newOrderCheckout) {
            $ids = collect($newOrderCheckout['items'] ?? [])->pluck('product_id')->unique()->values();
            $products = Product::whereIn('id', $ids)->where('status', '!=', 'rejected')->with(['brand', 'primaryImage'])->get()->keyBy('id');
            if ($products->count() !== $ids->count() || $ids->isEmpty()) {
                session()->forget('new_order_checkout');
                return redirect()->route('customer.new-order.create')->withErrors(['items' => 'Some selected products are no longer available. Please add them again.']);
            }

            $cartItems = collect($newOrderCheckout['items'])->map(function ($line) use ($products) {
                $product = $products->get((int) $line['product_id']);
                $item = new CartItem();
                $item->forceFill([
                    'product_id' => $product->id,
                    'quantity' => (int) $line['quantity'],
                    'price' => (float) ($product->discount_price > 0 ? $product->discount_price : $product->price),
                ]);
                $item->setRelation('product', $product);
                return $item;
            });
            $cartTotal = (float) $cartItems->sum(fn ($item) => $item->price * $item->quantity);
            $discount = $this->checkoutCouponDiscount((float) $cartTotal);
            $grandTotal = $cartTotal - $discount;
        } else {
            $cartItems  = $this->cartService->getCartItems();
            $cartTotal  = $this->cartService->getCartTotal();
            $discount   = session('checkout_coupon_code')
                ? $this->checkoutCouponDiscount((float) $cartTotal)
                : $this->cartService->getDiscountAmount();
            $grandTotal = $this->cartService->getGrandTotal();
        }

        $couponCode = session('checkout_coupon_code') ?: ($newOrderCheckout ? '' : ($this->cartService->getAppliedCoupon()?->code ?? ''));

        // Logged-in customer hole tar save kora thikana list dekhano hobe
        $savedAddresses = Auth::user()->customer
            ? Auth::user()->customer->shippingAddress
            : collect();

        $districts = self::$districts;

        // Verify kora email/name + ager save kora phone => form e auto boshbe (abar type korte hobe na)
        $user    = Auth::user();
        $contact = (array) session('cart_contact_details', []);
        $prefill = [
            'name'  => (string) ($newOrderCheckout['name'] ?? ($contact['name'] ?? $user->name)),
            'email' => (string) ($newOrderCheckout['email'] ?? $user->email),
            'phone' => (string) ($newOrderCheckout['phone'] ?? ($contact['phone'] ?? $this->resolvePhone($user, $user->customer, $savedAddresses->last()))),
        ];

        return view('frontend.checkout.index', compact(
            'cartItems', 'cartTotal', 'discount', 'grandTotal', 'savedAddresses', 'districts', 'prefill', 'couponCode'
        ));
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']]);
        $coupon = Coupon::whereRaw('LOWER(code) = ?', [mb_strtolower(trim($data['code']))])->live()->first();
        if (! $coupon) return response()->json(['success' => false, 'message' => 'Coupon code is invalid or expired.'], 422);
        $subtotal = $this->checkoutSubtotal();
        if ($coupon->min_order_amount && $subtotal < (float) $coupon->min_order_amount) {
            return response()->json(['success' => false, 'message' => 'Minimum order amount is ৳'.number_format($coupon->min_order_amount, 2).'.'], 422);
        }
        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return response()->json(['success' => false, 'message' => 'This coupon has reached its usage limit.'], 422);
        }
        session(['checkout_coupon_code' => $coupon->code]);
        return response()->json(['success' => true, 'message' => 'Coupon applied.', 'code' => $coupon->code, 'discount' => $this->couponDiscount($coupon, $subtotal)]);
    }

    public function removeCoupon()
    {
        session()->forget('checkout_coupon_code');
        return response()->json(['success' => true, 'discount' => 0]);
    }

    protected function checkoutSubtotal(): float
    {
        $manual = session('new_order_checkout');
        if ($manual) {
            $ids = collect($manual['items'] ?? [])->pluck('product_id');
            return (float) Product::whereIn('id', $ids)->where('status', '!=', 'rejected')->get()
                ->sum(fn ($product) => (float) ($product->discount_price > 0 ? $product->discount_price : $product->price)
                    * (int) collect($manual['items'])->firstWhere('product_id', $product->id)['quantity']);
        }
        return $this->cartService->getCartTotal();
    }

    protected function checkoutCouponDiscount(float $subtotal): float
    {
        $code = session('checkout_coupon_code');
        if ($code) {
            $coupon = Coupon::where('code', $code)->live()->first();
            if ($coupon && (! $coupon->min_order_amount || $subtotal >= (float) $coupon->min_order_amount)
                && (! $coupon->usage_limit || $coupon->used_count < $coupon->usage_limit)) {
                return $this->couponDiscount($coupon, $subtotal);
            }
            session()->forget('checkout_coupon_code');
        }
        return 0.0;
    }

    protected function couponDiscount(Coupon $coupon, float $subtotal): float
    {
        return $coupon->type === 'percentage'
            ? min($subtotal, round($subtotal * ((float) $coupon->value / 100), 2))
            : min($subtotal, (float) $coupon->value);
    }

    public function shippingCost(Request $request)
    {
        $request->validate(['city' => 'required|string', 'area' => 'nullable|string|max:150']);

        $shippingService = app(\App\Services\ShippingService::class);
        $newOrderCheckout = session('new_order_checkout');
        $items = $newOrderCheckout
            ? collect($newOrderCheckout['items'] ?? [])
            : $this->cartService->getCartItems();
        $resolved = $shippingService->calculateForItems([$request->area, $request->city], $items);

        return response()->json([
            'success'       => true,
            'shipping_cost' => (float) $resolved['shipping_cost'],
            'zone_name'     => $resolved['zone']->name ?? 'Standard',
            'breakdown'     => $resolved['breakdown'],
        ]);
    }

    /** Address save (new / edit) - order na korleo DB te thake */
    public function storeAddress(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Please login to continue.'], 401);
        }

        $data = $request->validate([
            'address_id'    => ['nullable', 'integer'],
            'name'          => ['nullable', 'string', 'max:120'],
            'phone'         => ['required', 'string', 'max:20'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city'          => ['required', 'string', 'max:100'],
            'address_type'  => ['nullable', 'in:home,office'],
        ]);

        $customer = Customer::firstOrCreate(['user_id' => Auth::id()]);

        $values = [
            'recipient_name' => $data['name'] ?: Auth::user()->name,
            'phone'          => $data['phone'],
            'address_line1'  => $data['address_line1'],
            'address_line2'  => $data['address_line2'] ?? null,
            'city'           => $data['city'],
        ];

        if (! empty($data['address_id'])) {
            // edit : onno customer er address chhuye na
            $address = $customer->shippingAddress()->findOrFail($data['address_id']);
        } else {
            // ekoi address duibar save hobe na
            $address = $customer->shippingAddress()
                ->where('phone', $values['phone'])
                ->where('address_line1', $values['address_line1'])
                ->where('city', $values['city'])
                ->first();

            if (! $address) {
                $address = $customer->shippingAddress()->make();
            }
        }

        if (! empty($data['address_type'])
            && Schema::hasColumn($address->getTable(), 'address_type')) {
            $values['address_type'] = $data['address_type'];
        }

        $address->forceFill($values)->save();

        // Phone ekbar dile account e save thake, porer bar auto boshbe
        $this->rememberPhone(Auth::user(), $customer, $values['phone']);

        return response()->json([
            'success' => true,
            'address' => [
                'id'             => $address->id,
                'recipient_name' => $address->recipient_name,
                'phone'          => $address->phone,
                'address_line1'  => $address->address_line1,
                'address_line2'  => $address->address_line2,
                'city'           => $address->city,
                'address_type'   => $data['address_type'] ?? null,
                'delete_url'     => route('checkout.address.destroy', $address->id),
            ],
        ]);
    }

    /** Saved address delete */
    public function destroyAddress($address)
    {
        if (! Auth::check()) {
            return response()->json(['success' => false], 401);
        }

        $customer = Auth::user()->customer;

        if (! $customer) {
            return response()->json(['success' => false], 404);
        }

        $customer->shippingAddress()->findOrFail($address)->delete();

        return response()->json(['success' => true]);
    }

    /** Phone khuje ber kora : customer -> user -> last saved address */
    protected function resolvePhone($user, $customer, $lastAddress = null): ?string
    {
        foreach ([$customer, $user] as $model) {
            if ($model && Schema::hasColumn($model->getTable(), 'phone') && ! empty($model->phone)) {
                return $model->phone;
            }
        }

        return $lastAddress->phone ?? null;
    }

    /** customer / user te phone column thakle ebong faka hole save kore rakhe */
    protected function rememberPhone($user, $customer, string $phone): void
    {
        foreach ([$customer, $user] as $model) {
            if ($model && Schema::hasColumn($model->getTable(), 'phone') && empty($model->phone)) {
                $model->forceFill(['phone' => $phone])->save();
            }
        }
    }

    public function store(PlaceOrderRequest $request)
    {
        if (! Auth::check()) {
            session()->put('url.intended', route('checkout.index'));

            return redirect()->route('otp.login');
        }

        $customerId = optional(Auth::user()->customer)->id;

        try {
            $newOrderCheckout = session('new_order_checkout');
            $order = $this->orderService->placeOrder([...$request->validated(), 'coupon_code' => session('checkout_coupon_code')], $customerId, $newOrderCheckout['items'] ?? null);
            if ($newOrderCheckout) session()->forget('new_order_checkout');
            session()->forget('checkout_coupon_code');

            return redirect()
                ->route('checkout.success', $order->order_number)
                ->with('success', 'Your order has been placed successfully!');

        } catch (\Throwable $e) {
            Log::error('Order placement failed: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Something went wrong. Please try again.');
        }
    }

    /**
     * Route parameter ta plain string hishebe nei (BD-ORD-0025),
     * jate route model binding (id diye khuja) er upor depend na korte hoy.
     */
    public function success(string $order)
    {
        $order = Order::query()
            ->where('order_number', $order)
            ->orWhere('id', ctype_digit($order) ? (int) $order : 0)
            ->firstOrFail();

        // Shudhu nijer order dekhte parbe
        abort_unless(
            Auth::check() && (int) $order->customer_id === (int) optional(Auth::user()->customer)->id,
            403
        );

        // Success page e relation lage na, tai eager load bad (missing relation e 500 hoto)
        return view('frontend.checkout.success', compact('order'));
    }
}