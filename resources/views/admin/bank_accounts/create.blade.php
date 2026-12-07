@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.bankAccounts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank accounts
        </a>
        @include('layouts.page_header', ['title' => 'New bank account'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.bankAccounts.store']) !!}
                @include('admin.bank_accounts.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
