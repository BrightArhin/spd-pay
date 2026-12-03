<?php

namespace App\Http\Controllers;

use App\Support\Guide;
use Illuminate\Support\Facades\Auth;

class GuideController extends Controller
{
    public function index()
    {
        $role = optional(Auth::user()->role)->name;

        return view('guide.index', [
            'chapters' => Guide::chapters(),
            'jobs' => Guide::jobsFor($role),
            'role' => $role,
        ]);
    }
}
