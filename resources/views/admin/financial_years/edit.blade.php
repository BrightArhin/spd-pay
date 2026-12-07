@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.financialYears.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Financial years
        </a>
        @include('layouts.page_header', ['title' => 'Edit financial year'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($financialYear, ['route' => ['admin.financialYears.update', $financialYear->id], 'method' => 'patch']) !!}
                @include('admin.financial_years.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
