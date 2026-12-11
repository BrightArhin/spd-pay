<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The session's current CSRF token, for pages that stay open a long time (js/spd-csrf.js).
 * Asking for it also keeps the sign-in alive while someone is working on a page.
 */
class CsrfTokenController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()
            ->json(['token' => $request->session()->token()])
            ->header('Cache-Control', 'no-store, private');
    }
}
