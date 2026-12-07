@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.chequeRecievals.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Cheque collection
        </a>
        @include('layouts.page_header', ['title' => 'Edit cheque collection'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($chequeRecieval, ['route' => ['admin.chequeRecievals.update', $chequeRecieval->id], 'method' => 'patch','files'=>true]) !!}
                @include('admin.cheque_recievals.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
