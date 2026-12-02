@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Roles',
            'subtitle' => 'Roles decide what each user can see and do.',
            'action' => ['label' => 'New role', 'href' => route('admin.roles.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.roles.table')
        </section>
    </div>
@endsection
