<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if (! $user) {
            return redirect()->route('otp.login');
        }

        $roleNames = $user->getRoleNames()->map(fn ($role) => strtolower(trim($role)));
        $hasStaffRole = $roleNames->contains(fn ($role) => $role !== 'customer');
        $hasCustomerProfile = $user->customer()->exists();

        if ($hasStaffRole || (! $roleNames->contains('customer') && ! $hasCustomerProfile)) {
            abort(403, 'This account does not have customer account access.');
        }

        return $next($request);
    }
}
