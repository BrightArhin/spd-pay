<?php

namespace App\DataTables\Admin;

use App\Models\Admin\ChequeRecieval;
use App\Models\Admin\Transaction;
use Carbon\Carbon;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class ChequeRecievalDataTable extends DataTable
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

        return $dataTable->addColumn('action', 'admin.cheque_recievals.datatables_actions')
            ->editColumn('created_at', function($cheque_receival){
                /** @var ChequeRecieval|\stdClass $cheque_receival  */
                return  Carbon::parse( $cheque_receival->created_at)->isoFormat('DD-MMMM-YYYY');
            });
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\ChequeRecieval $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(ChequeRecieval $model)
    {
        return $model->newQuery();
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

            'recipient_name',
            'phone_number',
            'receipt_number',
            'transcode',
            ['data' => 'created_at', 'name' => 'created_at', 'title' => 'Date received']
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'cheque_recievals_datatable_' . time();
    }
}
