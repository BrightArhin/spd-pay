<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use OwenIt\Auditing\Models\Audit;


class AuditController extends Controller
{
    public function index()
    {
        $audits = Audit::with('user')
            ->orderBy('created_at', 'desc')->get();
        return view('admin.audit', ['audits' => $audits]);
    }
}
