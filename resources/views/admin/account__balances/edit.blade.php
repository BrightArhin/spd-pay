@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountBalances.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account balances
        </a>
        @include('layouts.page_header', ['title' => 'Edit ledger entry'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($accountBalance, ['route' => ['admin.accountBalances.update', $accountBalance->id], 'method' => 'patch']) !!}
                @include('admin.account__balances.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
