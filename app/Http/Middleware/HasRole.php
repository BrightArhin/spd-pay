<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lets Admin and the listed roles through; everyone else goes back to the dashboard
 * (requests made by scripts get a plain 403 instead of a redirect).
 * Usage: ->middleware('role:Chief Cashier,Front Desk Cashier'), or ->middleware('role') for Admin only.
 */
class HasRole
{
    /** Every role that does work in the application. The default "User" role is not one of them. */
    public const STAFF = 'role:Chief Cashier,Deputy Director Finance,Accounts Manager,Front Desk Cashier,Petty Cashier,Cash Book Cashier';

    public function handle(Request $request, Closure $next, ...$roles)
    {
        $role = optional(optional(Auth::user())->role)->name;
        if ($role !== 'Admin' && !in_array($role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Your role is not allowed to do this.'], 403);
            }

            return redirect('/home');
        }

        return $next($request);
    }
}
