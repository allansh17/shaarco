<?php

namespace App\Http\Middleware;

use App\Models\StaffOrderAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Restrict /staff/orders* to:
 * - logged-in storefront customers (guard: local) listed in staff_order_access, or
 * - logged-in admin/staff accounts (default web guard).
 *
 * Guests are redirected to customer login with the intended URL preserved.
 */
class EnsureStaffOrderAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        $customer = Auth::guard('local')->user();

        if (!$customer) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('sign_in');
        }

        if (!StaffOrderAccess::grantsAccessTo((int) $customer->id)) {
            abort(403, 'Staff orders access is not granted for this account.');
        }

        return $next($request);
    }
}
