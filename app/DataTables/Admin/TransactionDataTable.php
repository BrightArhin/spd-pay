<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Payee;
use App\Models\Admin\Transaction;
use App\Models\User;
use App\Support\TransactionFilters;
use Carbon\Carbon;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class TransactionDataTable extends DataTable
{
    /**
     * Build DataTable class.
     *
     * @param mixed $query Results from query() method.
     * @return \Yajra\DataTables\DataTableAbstract
     */
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);

        return $dataTable->addColumn('action', 'admin.transactions.datatables_actions')
            ->editColumn('date', function ($transaction) {
                /** @var Transaction|\stdClass $transaction */
                return Carbon::parse($transaction->date)->isoFormat('DD MMM YYYY');
            })
            ->editColumn('amount', function ($transaction) {
                /** @var Transaction|\stdClass $transaction */
                return number_format($transaction->amount, 2);
            })
            ->addColumn('bank_display', function ($transaction) {
                /** @var Transaction|\stdClass $transaction */
                return collect([optional($transaction->bank_account)->account_number, optional($transaction->bank)->name])
                    ->filter()->implode(' · ');
            })
            ->rawColumns(['action']);
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Transaction $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Transaction $model)
    {
        $query = $model->newQuery()->with(['payee', 'bank', 'bank_account', 'user', 'account_type','account_sub']);

        return TransactionFilters::apply($query, TransactionFilters::normalise(request()->input('filter')));
    }


    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            // New id so browsers drop the state saved for the old 13-column layout.
            ->setTableId('transactionsTable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '100px', 'printable' => false])
            ->parameters([
                'dom' => 'Bfrtip',
                'stateSave' => true,
                'order' => [[5, 'desc']],
                'buttons' => [
                    ['extend' => 'create', 'className' => 'btn btn-default btn-sm no-corner',],
                    [
                        'extend' => 'colvis',
                        'text' => '<i class="fa fa-columns"></i> Columns',
                        'className' => 'btn btn-default btn-sm no-corner',
                        'columns' => range(0, count($this->getColumns()) - 1),
                        'postfixButtons' => [['extend' => 'colvisRestore', 'text' => 'Restore defaults']],
                    ],
                    ['extend' => 'export', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'print', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'reset', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'reload', 'className' => 'btn btn-default btn-sm no-corner',],
                ],
            ]);
    }

    /**
     * Get columns. Columns with 'visible' => false are hidden on screen but stay
     * searchable, can be turned on under "Columns", and are included in exports.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            ['data' => 'transcode', 'name' => 'transcode', 'title' => 'Voucher No.'],
            ['data' => 'payee.name', 'name' => 'payee.name', 'title' => 'Payee', 'className' => 'spd-clip'],
            ['data' => 'bank_display', 'name' => 'bank_account.account_number', 'title' => 'Bank account', 'orderable' => false, 'className' => 'spd-clip'],
            ['data' => 'amount', 'name' => 'amount', 'title' => 'Amount (GH¢)', 'className' => 'text-right'],
            ['data' => 'cheque_no', 'name' => 'cheque_no', 'title' => 'Cheque No.'],
            ['data' => 'date', 'name' => 'date', 'title' => 'Cheque date'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status'],

            ['data' => 'bank.name', 'name' => 'bank.name', 'title' => 'Bank', 'visible' => false],
            ['data' => 'v_date', 'name' => 'v_date', 'title' => 'Voucher rec. date', 'visible' => false],
            ['data' => 'account_type.name', 'name' => 'account_type.name', 'title' => 'Account type', 'visible' => false],
            ['data' => 'account_sub.name', 'name' => 'account_sub.name', 'title' => 'Account sub', 'visible' => false],
            ['data' => 'user.name', 'name' => 'user.name', 'title' => 'Recorded by', 'visible' => false],
        ];
    }
    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'transactions_datatable_' . time();
    }
}
