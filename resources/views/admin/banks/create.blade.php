@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.banks.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Banks &amp; branches
        </a>
        @include('layouts.page_header', ['title' => 'New bank'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.banks.store','id'=>'bank_form']) !!}
                @include('admin.banks.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
