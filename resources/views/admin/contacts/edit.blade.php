@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.contacts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank contacts
        </a>
        @include('layouts.page_header', ['title' => 'Edit bank contact'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($contact, ['route' => ['admin.contacts.update', $contact->id], 'method' => 'patch']) !!}
                @include('admin.contacts.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
