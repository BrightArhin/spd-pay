@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.contacts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank contacts
        </a>
        @include('layouts.page_header', ['title' => $contact->email, 'subtitle' => 'Bank contact details'])

        <section class="spd-form-card">
            @include('admin.contacts.show_fields')
        </section>
    </div>
@endsection
