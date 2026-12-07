@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.references.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Reference formats
        </a>
        @include('layouts.page_header', ['title' => 'New reference format'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.references.store']) !!}
                @include('admin.references.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
