<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Bank;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class BankDataTable extends DataTable
{
    private const CHIPS_SHOWN = 3;

    /**
     * Build DataTable class.
     *
     * @param mixed $query Results from query() method.
     * @return \Yajra\DataTables\DataTableAbstract
     */
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);

        return $dataTable
            ->editColumn('name', function ($bank) {
                return '<a class="spd-cell-link" href="' . route('admin.banks.setup', $bank->id) . '">' . e($bank->name) . '</a>';
            })
            ->addColumn('branch_list', function ($bank) {
                return $this->chips($bank, $bank->branches->sortBy('name')->pluck('name'), 'branches');
            })
            ->addColumn('account_list', function ($bank) {
                return $this->chips($bank, $bank->accounts->sortBy('account_number')->pluck('account_number'), 'accounts', 'spd-chip--mono');
            })
            ->addColumn('contact_list', function ($bank) {
                return $this->chips($bank, $bank->contacts->sortBy('email')->pluck('email')->unique()->values(), 'contacts');
            })
            ->filterColumn('branch_list', function ($query, $keyword) {
                $query->whereHas('branches', function ($q) use ($keyword) { $q->where('branches.name', 'like', '%' . $keyword . '%'); });
            })
            ->filterColumn('account_list', function ($query, $keyword) {
                $query->whereHas('accounts', function ($q) use ($keyword) { $q->where('account_number', 'like', '%' . $keyword . '%'); });
            })
            ->filterColumn('contact_list', function ($query, $keyword) {
                $query->whereHas('contacts', function ($q) use ($keyword) { $q->where('email', 'like', '%' . $keyword . '%'); });
            })
            ->addColumn('action', 'admin.banks.datatables_actions')
            ->rawColumns(['name', 'branch_list', 'account_list', 'contact_list', 'action']);
    }

    /**
     * The first few names as chips, then "+N more" linking to the bank's setup page.
     * Hidden commas keep exports and prints readable ("Ridge, Accra Main").
     */
    private function chips($bank, $items, string $what, string $extra = ''): string
    {
        $setup = route('admin.banks.setup', $bank->id);
        if ($items->isEmpty()) {
            return '<a class="spd-chips__none" href="' . $setup . '">No ' . $what . ' yet</a>';
        }
        $sep = '<span class="spd-chips__sep">, </span>';
        $html = $items->take(self::CHIPS_SHOWN)->map(function ($text) use ($extra) {
            return '<span class="spd-chip ' . $extra . '" title="' . e($text) . '">' . e($text) . '</span>';
        })->implode($sep);
        $rest = $items->count() - self::CHIPS_SHOWN;
        if ($rest > 0) {
            $html .= $sep . '<a class="spd-chip spd-chip--more" href="' . $setup . '" title="'
                . e($items->slice(self::CHIPS_SHOWN)->implode(', ')) . '">+' . $rest . ' more</a>';
        }

        return '<div class="spd-chips">' . $html . '</div>';
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Bank $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Bank $model)
    {
        return $model->newQuery()->with([
            'branches:branches.id,branches.name',
            'accounts:id,bank_id,account_number',
            'contacts:id,bank_id,email',
        ]);
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '120px', 'printable' => false])
            ->parameters([
                'dom'       => 'Bfrtip',
                'stateSave' => true,
                'order'     => [[0, 'desc']],
                'buttons'   => [
                    ['extend' => 'create', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'export', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'print', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'reset', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'reload', 'className' => 'btn btn-default btn-sm no-corner',],
                ],
            ]);
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            'name',
            'branch_list' => ['title' => 'Branches', 'orderable' => false],
            'account_list' => ['title' => 'Accounts', 'orderable' => false],
            'contact_list' => ['title' => 'Contacts', 'orderable' => false],
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'banks_datatable_' . time();
    }
}
