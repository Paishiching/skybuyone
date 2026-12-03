<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class PanelLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $user = Auth::guard('admin')->user();
        $destination = $user?->hasRole('superadmin') ? 'superadmin.dashboards' : 'admin.dashboards';

        return redirect()->intended(route($destination));
    }
}
