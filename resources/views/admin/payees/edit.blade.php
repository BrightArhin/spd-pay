@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.payees.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Payees
        </a>
        @include('layouts.page_header', ['title' => 'Edit payee'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($payee, ['route' => ['admin.payees.update', $payee->id], 'method' => 'patch']) !!}
                @include('admin.payees.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
