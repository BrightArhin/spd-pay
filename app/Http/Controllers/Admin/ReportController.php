<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Models\Admin\AccountType;
use App\Models\Admin\Bank;
use App\Support\Reports;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** The single Reports page: payments, receipts and bank balances, chosen by ?type=. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$type, $types] = $this->resolveType($request);
        $filters = Reports::filters($request->query(), $type);
        $report = Reports::run($type, $filters);

        // The print view lists every row on one page; the screen pages through them.
        $printing = $request->boolean('print');
        $perPage = (int) $request->query('per_page');
        if (!in_array($perPage, Reports::PER_PAGE_OPTIONS, true)) {
            $perPage = Reports::PER_PAGE;
        }
        $page = $printing ? 1 : max(1, (int) $request->query('page', 1));
        $lastPage = max(1, (int) ceil($report['count'] / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $rows = $printing
            ? array_slice($report['rows'], 0, Reports::PRINT_LIMIT)
            : array_slice($report['rows'], ($page - 1) * $perPage, $perPage);
        $paginator = (new LengthAwarePaginator($rows, $report['count'], $perPage, $page, [
            'path' => $request->url(),
            'pageName' => 'page',
        ]))->appends(Arr::except($request->query(), ['page', 'print']))->onEachSide(1);

        return view('admin.reports.index', [
            'type' => $type,
            'types' => $types,
            'filters' => $filters,
            'report' => $report,
            'rows' => $rows,
            'paginator' => $paginator,
            'perPage' => $perPage,
            'printing' => $printing,
            'banks' => Bank::orderBy('name')->pluck('name', 'id'),
            'accounts' => DB::table('bank_accounts')->leftJoin('banks', 'banks.id', '=', 'bank_accounts.bank_id')
                ->orderBy('banks.name')->orderBy('bank_accounts.account_number')
                ->get(['bank_accounts.id', 'bank_accounts.bank_id', 'bank_accounts.account_number', 'banks.name as bank']),
            'accountTypes' => AccountType::orderBy('name')->pluck('name', 'id'),
            'codes' => DB::table('receipt_codes')->orderBy('name')->get(['id', 'name', 'account_code']),
        ]);
    }

    public function export(Request $request)
    {
        [$type] = $this->resolveType($request);
        $report = Reports::run($type, Reports::filters($request->query(), $type));
        $name = Str::slug($report['title']) . '-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new ReportExport($report), $name);
    }

    /** Old report URLs land on the matching report type. */
    public function legacy(string $type)
    {
        return redirect()->route('admin.reports.index', ['type' => $type]);
    }

    private function resolveType(Request $request): array
    {
        $types = Reports::typesFor(Auth::user());
        abort_if(empty($types), 403);

        $type = is_string($request->query('type')) ? $request->query('type') : '';
        if (!array_key_exists($type, Reports::TYPES)) {
            $type = array_key_first($types);
        }
        abort_unless(array_key_exists($type, $types), 403, 'You do not have access to this report.');

        return [$type, $types];
    }
}
