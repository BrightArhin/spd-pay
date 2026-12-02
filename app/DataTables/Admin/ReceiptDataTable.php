<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Receipt;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class ReceiptDataTable extends DataTable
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

        return $dataTable->addColumn('action', 'admin.receipts.datatables_actions');
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Receipt $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Receipt $model)
    {
        return $model->newQuery()->with(['receipt_code','banks','branches']);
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
            ['data' => 'receipt_date', 'name' => 'receipt_date', 'title' => 'Receipt Date'],
            ['data' => 'receipt_number', 'name' => 'receipt_number', 'title' => 'Receipt No.'],
            ['data' => 'banks.name', 'name' => 'banks.name', 'title' => 'Banks'],
            ['data' => 'branches.name', 'name' => 'branches.name', 'title' => 'Branch'],
            'payee',
            'amount',
            ['data' => 'narration', 'name' => 'narration', 'title' => 'Purpose/Description'],
            ['data' => 'receipt_code.name', 'name' => 'receiptCode.name', 'title' => 'Account Name'],
            ['data' => 'receipt_code.account_code', 'name' => 'receiptCode.account_code', 'title' => 'Account Code'],
            'payment_mode',
            'cheque_no' ? 'cheque_no'  : 'CASH'
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'receipts_datatable_' . time();
    }
}
