@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.bankAccounts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank accounts
        </a>
        @include('layouts.page_header', ['title' => 'Edit bank account'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($bankAccount, ['route' => ['admin.bankAccounts.update', $bankAccount->id], 'method' => 'patch']) !!}
                @include('admin.bank_accounts.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
