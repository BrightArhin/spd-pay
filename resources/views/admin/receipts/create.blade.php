@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.receipts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipts
        </a>
        @include('layouts.page_header', ['title' => 'New receipt'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.receipts.store' , 'id'=>'receipt_form', 'data-loader-text' => 'Saving receipt…']) !!}
                @include('admin.receipts.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
