@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank contacts',
            'subtitle' => 'Branch contacts who receive bank advice by email. Add or change these from each bank\'s page under Banks.',
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.contacts.table')
        </section>
    </div>
@endsection
