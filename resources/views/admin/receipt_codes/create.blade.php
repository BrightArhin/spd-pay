@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.receiptCodes.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipt codes
        </a>
        @include('layouts.page_header', ['title' => 'New receipt code'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.receiptCodes.store']) !!}
                @include('admin.receipt_codes.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
