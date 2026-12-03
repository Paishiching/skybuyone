<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;

class CustomerRegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return $this->isWebsiteCustomer(Auth::guard('web')->user())
            ? redirect()->route('customer.dashboard')
            : view('auth.register');
    }

    public function store(Request $request, CreateNewUser $creator): RedirectResponse
    {
        if ($this->isWebsiteCustomer(Auth::guard('web')->user())) {
            return redirect()->route('customer.dashboard');
        }

        $user = $creator->create($request->all());

        if (Role::where('name', 'customer')->where('guard_name', 'web')->exists() && ! $user->hasRole('customer')) {
            $user->assignRole('customer');
        }

        Customer::firstOrCreate(['user_id' => $user->id]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard');
    }

    private function isWebsiteCustomer(?\App\Models\User $user): bool
    {
        if (! $user) {
            return false;
        }

        $roles = $user->getRoleNames()->map(fn ($role) => strtolower(trim($role)));
        $isCustomer = $roles->contains('customer') || $user->customer()->exists();

        return $isCustomer && $roles->every(fn ($role) => $role === 'customer');
    }
}
