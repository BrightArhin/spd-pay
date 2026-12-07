@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.receiptIncrements.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipt numbering
        </a>
        @include('layouts.page_header', ['title' => 'Edit receipt numbering'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($receiptIncrement, ['route' => ['admin.receiptIncrements.update', $receiptIncrement->id], 'method' => 'patch']) !!}
                @include('admin.receipt_increments.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
