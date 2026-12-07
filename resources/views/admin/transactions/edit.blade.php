@extends('layouts.app')

@php
    $role = optional(Auth::user()->role)->name;
    $frontDesk = in_array($role, ['Front Desk Cashier', 'Admin'], true);
@endphp

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.transactions.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Transactions
        </a>
        @include('layouts.page_header', ['title' => 'Edit transaction'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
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
            @endif
        </section>
    </div>
@endsection
