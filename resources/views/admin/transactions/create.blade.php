@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.transactions.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Transactions
        </a>
        @include('layouts.page_header', ['title' => 'New transaction', 'subtitle' => 'Record a payment request. It then goes to the Chief Cashier to choose the bank account.'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'storeTransaction', 'id'=>'transaction_form']) !!}
                @include('admin.transactions.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
