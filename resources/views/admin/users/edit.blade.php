@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.users.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Users
        </a>
        @include('layouts.page_header', ['title' => 'Edit user'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($user, ['route' => ['admin.users.update', $user->id], 'method' => 'patch']) !!}
                @include('admin.users.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
