<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class PanelAuthController extends Controller
{
    public function showStaffLogin(): RedirectResponse|\Illuminate\Contracts\View\View
    {
        if (Auth::guard('staff')->check()) {
            return redirect(request()->getSchemeAndHttpHost() . $this->staffDashboardUrl(Auth::guard('staff')->user()));
        }

        return view('auth.orderpanel-login');
    }

    public function staffLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('staff')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        $user = Auth::guard('staff')->user();
        $hasPanelAccess = $user->getAllPermissions()->contains(fn ($permission) =>
            Str::startsWith($permission->name, ['admin.', 'superadmin.'])
        );

        if (! $hasPanelAccess || $user->hasRole('admin') || $user->hasRole('superadmin')) {
            Auth::guard('staff')->logout();
            throw ValidationException::withMessages(['email' => 'This account does not have staff panel access.']);
        }

        $request->session()->regenerate();

        return redirect($request->getSchemeAndHttpHost() . $this->staffDashboardUrl($user));
    }

    public function logoutStaff(Request $request): RedirectResponse
    {
        Auth::guard('staff')->logout();
        $request->session()->regenerateToken();

        return redirect('/orderpanel')->with('status', 'You have been signed out.');
    }

    public function logoutAdmin(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    public function logoutWebsite(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('homes')->with('status', 'You have been signed out.');
    }

    private function staffDashboardUrl(User $user): string
    {
        $hasSuperAdminRoutes = $user->getAllPermissions()->contains(fn ($permission) =>
            Str::startsWith($permission->name, 'superadmin.')
        );

        return '/orderpanel/' . ($hasSuperAdminRoutes ? 'superadmin' : 'admin') . '/dashboards';
    }
}
