@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.pVNumbers.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> PV numbers
        </a>
        @include('layouts.page_header', ['title' => 'New PV number format'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.pVNumbers.store']) !!}
                @include('admin.p_v__numbers.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
