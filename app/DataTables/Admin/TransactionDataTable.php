<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Payee;
use App\Models\Admin\Transaction;
use App\Models\User;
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
                return Carbon::parse($transaction->date)->isoFormat('DD-MMMM-YYYY');
            })
            ->editColumn('amount', function ($transaction) {
                /** @var Transaction|\stdClass $transaction */
                return number_format($transaction->amount, 2);
            })->editColumn('status', function ($transaction) {
                /** @var Transaction|\stdClass $transaction */
                if ($transaction->status == 'COMPLETED') {
                    return "<div style='color: limegreen'>" . $transaction->status . "</div>";
                } else if ($transaction->status == 'AWAITING') {
                    return "<div style='color: blue'>" . $transaction->status . "</div>";
                } else {
                    return "<div style='color: red'>" . $transaction->status . "</div>";
                }
            })->rawColumns(['status', 'action']);
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Transaction $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Transaction $model)
    {
        return $model->newQuery()->with(['payee', 'bank', 'bank_account', 'user', 'account_type','account_sub']);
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
                'dom' => 'Bfrtip',
                'stateSave' => true,
                'order' => [[0, 'asc']],
                'buttons' => [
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

            ['data' => 'v_date', 'name' => 'v_date', 'title' => 'Voucher Rec.Date'],
            ['data' => 'payee.name', 'name' => 'payee.name', 'title' => 'Payee'],
            ['data' => 'bank.name', 'name' => 'bank.name', 'title' => 'Bank'],
            ['data' => 'bank_account.account_number', 'name' => 'bank_account.account_number', 'title' => 'Bank Code'],
            ['data' => 'amount', 'name' => 'amount', 'title' => 'Amount(GH¢)'],

            ['data' => 'cheque_no', 'name' => 'cheque_no', 'title' => 'Cheque No'],
            ['data' => 'date', 'name' => 'date', 'title' => 'Cheque Date'],
            ['data' => 'account_type.name', 'name' => 'account_type.name', 'title' => 'Account Type'],
            ['data' => 'account_sub.name', 'name' => 'account_sub.name', 'title' => 'Account Sub'],

            ['data' => 'transcode', 'name' => 'transcode', 'title' => 'Voucher Number'],
            ['data' => 'user.name', 'name' => 'user.name', 'title' => 'Recorded By'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status'],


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
