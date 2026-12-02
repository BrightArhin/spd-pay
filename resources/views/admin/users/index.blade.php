@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Users',
            'subtitle' => 'People with access to SPD PAY.',
            'action' => ['label' => 'New user', 'href' => route('admin.users.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.users.table')
        </section>
    </div>
@endsection
