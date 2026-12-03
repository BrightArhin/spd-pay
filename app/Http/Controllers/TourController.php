<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TourController extends Controller
{
    /** Finishing or skipping the welcome tour both count: it isn't shown automatically again. */
    public function seen()
    {
        // A plain query, so the audit trail isn't filled with tour clicks.
        User::whereKey(Auth::id())->whereNull('tour_seen_at')->update(['tour_seen_at' => now()]);

        return response()->noContent();
    }
}
