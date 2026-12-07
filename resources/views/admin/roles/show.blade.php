@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.roles.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Roles
        </a>
        @include('layouts.page_header', ['title' => $role->name, 'subtitle' => 'Role details'])

        <section class="spd-form-card">
            @include('admin.roles.show_fields')
        </section>
    </div>
@endsection
