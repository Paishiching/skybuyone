<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireLoginForCart
{
    /**
     * Guest Add to Cart / Buy Now click korle :
     *  - product ta session e rakhe (login er por cart e add hobe)
     *  - login/verify page e pathay
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            return $next($request);
        }

        session()->put('pending_cart', [
            'product_id'          => $request->input('product_id'),
            'variant_id'          => $request->input('variant_id'),
            'quantity'            => max(1, (int) $request->input('quantity', 1)),
            'ac_spec'             => $request->input('ac_spec'),
            'selected_attributes' => $request->input('selected_attributes'),
            'buy_now'             => $request->boolean('buy_now'),
        ]);

        // Buy Now => form submit er por checkout ; Add to Cart => popup submit er por dashboard
        session()->put(
            'url.intended',
            $request->boolean('buy_now') ? route('checkout.index') : route('customer.dashboard')
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'        => false,
                'login_required' => true,
                'popup'          => true,
                'buy_now'        => $request->boolean('buy_now'),
                'message'        => 'Please enter your name and mobile number to continue.',
            ], 401);
        }

        return redirect()->route('otp.login');
    }

    protected function previousUrl(): string
    {
        $prev = url()->previous();

        return str_starts_with($prev, url('/')) ? $prev : route('homes');
    }
}
