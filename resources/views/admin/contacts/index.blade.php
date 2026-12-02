@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank contacts',
            'subtitle' => 'Branch contacts who receive bank advice by email.',
            'action' => ['label' => 'New contact', 'href' => route('admin.contacts.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.contacts.table')
        </section>
    </div>
@endsection
