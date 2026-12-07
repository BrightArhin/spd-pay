@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.users.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Users
        </a>
        @include('layouts.page_header', ['title' => $user->name, 'subtitle' => 'User details'])

        <section class="spd-form-card">
            @include('admin.users.show_fields')
        </section>
    </div>
@endsection
