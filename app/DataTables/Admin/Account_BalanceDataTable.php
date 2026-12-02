<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Account_Balance;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Branch;
use App\Models\Admin\Transaction;
use App\Support\BalanceSettings;
use Carbon\Carbon;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class Account_BalanceDataTable extends DataTable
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

        return $dataTable->addColumn('action', 'admin.account__balances.datatables_actions')
//            ->editColumn('bank_account', function ($account_balance) {
//            /** @var Account_Balance|\stdClass $account_balance */
//                $bank_account = BankAccount::find($account_balance->bank_account);
//            return $bank_account->account_number;
//        })
            ->editColumn('bank', function ($account_balance) {
                /** @var Account_Balance|\stdClass $account_balance */
                return optional(Bank::find($account_balance->bank))->name;
            })
            ->editColumn('created_at', function ($account_balance) {
                return $account_balance->created_at ? $account_balance->created_at->isoFormat('DD MMM YYYY') : '';
            })
            ->editColumn('trans_type', function ($account_balance) {
                $labels = [
                    'INITIAL DEPOSIT' => ['Opening balance', 'green'], 'FUNDS_TRANSFER' => ['Funds transfer', 'neutral'],
                    'TRANSFER_CREDIT' => ['Transfer in', 'green'], 'INTEREST' => ['Interest', 'green'],
                    'RECEIPTS' => ['Receipts', 'green'], 'CHARGES' => ['Charges', 'red'],
                    'TRANSFER_DEBIT' => ['Payment', 'red'], 'ADVICE_PAYMENTS' => ['Advice payments', 'red'],
                ];
                [$label, $tone] = $labels[$account_balance->trans_type] ?? [$account_balance->trans_type, 'neutral'];
                if (!BalanceSettings::includes((string) $account_balance->trans_type)) {
                    return '<span class="spd-pill spd-pill--muted">' . e($label) . '</span><span class="spd-not-counted" title="Excluded in Balance settings">not counted</span>';
                }

                return '<span class="spd-pill spd-pill--' . $tone . '">' . e($label) . '</span>';
            })->editColumn('amount', function ($account_balance) {
                /** @var Account_Balance|\stdClass $account_balance */
                return number_format($account_balance->amount, 2);
            })
            ->editColumn('current_balance', function ($account_balance) {
                /** @var Account_Balance|\stdClass $account_balance */
                return number_format($account_balance->current_balance, 2);
            })
            ->editColumn('prev_balance', function ($account_balance) {
                /** @var Account_Balance|\stdClass $account_balance */
                return number_format($account_balance->prev_balance, 2);
            })
            ->rawColumns(['trans_type', 'action']);
//->editColumn('branch', function ($account_balance) {
//                /** @var Account_Balance|\stdClass $account_balance */
//                $branch = Branch::find($account_balance->branch);
//                return $branch->name;
//            });
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Account_Balance $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Account_Balance $model)
    {
        // Newest first; id breaks ties between entries recorded in the same second.
        return $model->newQuery()->with(['branch','bank_account',])->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('accountBalancesTable')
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
            ['data' => 'created_at', 'name' => 'created_at', 'title' => 'Date'],
           'bank',
//            'branch',
//            'bank_account',
//            ['data' => 'bank.name', 'name' => 'bank.name', 'title' => 'Bank'],
            ['data' => 'branch.name', 'name' => 'branch.name', 'title' => 'Branch'],
            ['data' => 'bank_account.account_number', 'name' => 'bank_account.account_number', 'title' => 'Account Number'],
            'description',
            ['data' => 'prev_balance', 'name' => 'prev_balance', 'title' => 'Prev. Balance(GH¢)'],
            ['data' => 'trans_type', 'name' => 'trans_type', 'title' => 'Type'],
            ['data' => 'amount', 'name' => 'amount', 'title' => 'Amount(GH¢)'],
            ['data' => 'current_balance', 'name' => 'current_balance', 'title' => 'Current Balance(GH¢)'],
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'account__balances_datatable_' . time();
    }
}
