@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.roles.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Roles
        </a>
        @include('layouts.page_header', ['title' => 'Edit role'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($role, ['route' => ['admin.roles.update', $role->id], 'method' => 'patch']) !!}
                @include('admin.roles.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
