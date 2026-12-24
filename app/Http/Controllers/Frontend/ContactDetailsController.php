<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ContactDetailsController extends Controller
{
    public function __construct(protected CartService $cartService)
    {
    }

    /**
     * Guest Add to Cart / Buy Now popup theke name + phone niye:
     *  - customer account khuje ber kore / notun account banay
     *  - web guard e login kore (dashboard access)
     *  - pending product ta cart e add kore
     *  - checkout er jonno name + phone session/account e save rakhe
     */
    public function store(Request $request)
    {
        $inputPhone = $request->input('phone');
        $phone = strtr(is_string($inputPhone) ? $inputPhone : '', [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $phone = preg_replace('/[\s-]+/u', '', $phone);
        $phone = preg_replace('/^\+?880(?=1)/', '0', $phone);

        $inputName = $request->input('name');
        $name = is_string($inputName) ? trim(preg_replace('/\s+/u', ' ', $inputName)) : '';

        $request->merge([
            'name'  => $name,
            'phone' => $phone,
        ]);

        $details = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
        ], [
            'name.required' => 'Please enter your full name.',
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Please enter a valid Bangladeshi mobile number, such as 01712345678.',
        ]);

        $user = User::where('phone', $details['phone'])->first();

        if ($user) {
            // Staff account e phone diye customer login kora jabe na.
            $isStaff = method_exists($user, 'roles')
                && $user->roles()->where('name', '!=', 'customer')->exists();

            if ($isStaff) {
                $message = 'This mobile number belongs to a staff account. Please use the staff login.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'errors'  => ['phone' => [$message]],
                    ], 422);
                }

                return back()->withInput()->withErrors(['phone' => $message]);
            }

            $user->forceFill([
                'name'  => $details['name'],
                'phone' => $details['phone'],
            ]);
            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
            }
            $user->save();
        } else {
            $email = $details['phone'] . '@guest.buydor.local';
            if (User::where('email', $email)->exists()) {
                $email = $details['phone'] . '.' . Str::lower(Str::random(6)) . '@guest.buydor.local';
            }

            $attributes = [
                'name'              => $details['name'],
                'email'             => $email,
                'phone'             => $details['phone'],
                'password'          => Str::random(40),
                'email_verified_at' => now(),
            ];

            // users.status column integer hole 1, text hole 'active'
            if (Schema::hasColumn('users', 'status')) {
                $numeric = in_array(strtolower((string) Schema::getColumnType('users', 'status')),
                    ['int', 'integer', 'tinyint', 'smallint', 'mediumint', 'bigint', 'boolean', 'bool'], true);
                $attributes['status'] = $numeric ? 1 : 'active';
            }

            $user = User::create($attributes);
        }

        if (method_exists($user, 'assignRole')
            && Role::where('name', 'customer')->exists()
            && ! $user->hasRole('customer')) {
            $user->assignRole('customer');
        }

        $customer = Customer::firstOrCreate(['user_id' => $user->id]);

        // Checkout-e ei name/phone auto boshbe.
        $request->session()->put('cart_contact_details', [
            'name'  => $details['name'],
            'phone' => $details['phone'],
        ]);

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        // Guest cart er item gulo customer cart e merge koro.
        $this->cartService->mergeGuestCartIntoCustomer($customer->id);

        $buyNow = false;
        $pending = $request->session()->pull('pending_cart');

        if ($pending && ! empty($pending['product_id'])) {
            $buyNow = ! empty($pending['buy_now']);

            try {
                $this->cartService->addItem(
                    (int) $pending['product_id'],
                    ! empty($pending['variant_id']) ? (int) $pending['variant_id'] : null,
                    max(1, (int) ($pending['quantity'] ?? 1)),
                    is_array($pending['ac_spec'] ?? null) ? $pending['ac_spec'] : null,
                    is_array($pending['selected_attributes'] ?? null) ? $pending['selected_attributes'] : null
                );
            } catch (\Throwable $e) {
                Log::warning('Pending cart add failed after contact login: ' . $e->getMessage());
            }
        }

        $request->session()->forget('url.intended');

        $redirect = $buyNow ? route('checkout.index') : route('customer.dashboard');

        if ($request->expectsJson()) {
            return response()->json([
                'success'    => true,
                'message'    => $buyNow ? 'Details saved. Redirecting to checkout...' : 'Product added to cart.',
                'cart_count' => $this->cartService->getCartCount(),
                'redirect'   => $redirect,
                'csrf_token' => csrf_token(),
            ]);
        }

        return redirect($redirect)->with('success', 'Product added to cart.');
    }
}
