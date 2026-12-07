@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountTypes.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account types
        </a>
        @include('layouts.page_header', ['title' => 'Edit account type'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($accountType, ['route' => ['admin.accountTypes.update', $accountType->id], 'method' => 'patch']) !!}
                @include('admin.account_types.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
