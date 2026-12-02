<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Advice;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class AdviceDataTable extends DataTable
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

        return $dataTable->addColumn('action', 'admin.advice.datatables_actions')
            ->editColumn('from_date', function($advice){
                /** @var Advice|\stdClass $transaction  */
                return  Carbon::parse( $advice->from_date)->isoFormat('DD-MMMM-YYYY');
            })    ->editColumn('to_date', function($advice){
                /** @var Advice|\stdClass $transaction  */
                return  Carbon::parse( $advice->to_date)->isoFormat('DD-MMMM-YYYY');
            });
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\Advice $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Advice $model)
    {
        return $model->newQuery()->with(['bank','bank_account']);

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
            'reference',
            'bank_id',
            ['data' => 'bank_account.account_number', 'name' => 'bank_account.account_number', 'title' => 'Bank Code'],
            'from_date',
            'to_date',
            'status',
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'advice_datatable_' . time();
    }
}
