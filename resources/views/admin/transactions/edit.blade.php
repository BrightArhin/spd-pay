@extends('layouts.app')

@section('content')
    <ol class="breadcrumb">
          <li class="breadcrumb-item">
             <a href="{!! route('admin.transactions.index') !!}">Transaction</a>
          </li>
          <li class="breadcrumb-item active">Edit</li>
        </ol>
    <div class="container-fluid">
         <div class="animated fadeIn">
             @include('coreui-templates::common.errors')
             <div class="row">
                 <div class="col-lg-12">
                      <div class="card">
                          <div class="card-header">
                              <i class="fa fa-edit fa-lg"></i>
                              <strong>Edit Transaction</strong>
                          </div>
                          <div class="card-body">
                              @if(Auth::user()->role->name == 'Front Desk Cashier')
                                  @if($transaction->status == 'PENDING')
                                      {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'transaction-edit_form']) !!}

                                          @include('admin.transactions.fields')

                                      {!! Form::close() !!}
                                  @elseif($transaction->status == 'BANK_DETAILS_ADDED' || 'READY_FOR_ADVICE' || 'AWAITING')
                                      {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'fd_transaction-edit_form']) !!}

                                        @include('admin.transactions.fd_fields')

                                      {!! Form::close() !!}
                                  @endif
                              @endif

                                  @if(Auth::user()->role->name == 'Chief Cashier')
                                      {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'cc_transaction_edit_form']) !!}

                                      @include('admin.transactions.cc_fields')

                                      {!! Form::close() !!}
                                  @endif
                            </div>
                        </div>
                    </div>
                </div>
         </div>
    </div>
@endsection
