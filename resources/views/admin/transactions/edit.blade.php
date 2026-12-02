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
                              @php
                                  $role = optional(Auth::user()->role)->name;
                                  $frontDesk = in_array($role, ['Front Desk Cashier', 'Admin'], true);
                              @endphp
                              @if($frontDesk && $transaction->status === 'PENDING')
                                  {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'transaction-edit_form']) !!}
                                      @include('admin.transactions.fields')
                                  {!! Form::close() !!}
                              @elseif($frontDesk && in_array($transaction->status, ['BANK_DETAILS_ADDED', 'READY_FOR_ADVICE', 'AWAITING'], true))
                                  {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'fd_transaction-edit_form']) !!}
                                      @include('admin.transactions.fd_fields')
                                  {!! Form::close() !!}
                              @elseif($role === 'Chief Cashier')
                                  {!! Form::model($transaction, ['route' => ['admin.transactions.update', $transaction->id], 'method' => 'patch' ,'id'=>'cc_transaction_edit_form']) !!}
                                      @include('admin.transactions.cc_fields')
                                  {!! Form::close() !!}
                              @else
                                  <p class="spd-empty"><i class="material-icons" aria-hidden="true">lock</i>Your role can view this transaction but not edit it.</p>
                              @endif                            </div>
                        </div>
                    </div>
                </div>
         </div>
    </div>
@endsection
