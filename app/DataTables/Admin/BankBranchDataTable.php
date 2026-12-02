<?php

namespace App\DataTables\Admin;

use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\BankBranch;
use App\Models\Admin\Branch;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class BankBranchDataTable extends DataTable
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

        return $dataTable->addColumn('action', 'admin.bank_branches.datatables_actions');

    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\Models\BankBranch $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(BankBranch $model)
    {
        return $model->newQuery()->with(['bank','branch']);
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
//            ->addAction(['width' => '120px', 'printable' => false])
            ->parameters([
                'dom'       => 'Bfrtip',
                'stateSave' => true,
                'order'     => [[0, 'desc']],
                'buttons'   => [

                    ['extend' => 'export', 'className' => 'btn btn-default btn-sm no-corner',],
                    ['extend' => 'print', 'className' => 'btn btn-default btn-sm no-corner',],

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

            ['data' => 'bank.name', 'name' => 'bank.name', 'title' => 'Bank'],
            ['data' => 'branch.name', 'name' => 'branch.name', 'title' => 'Branch']
        ];
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename()
    {
        return 'bank_branches_datatable_' . time();
    }
}
