@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'References',
            'subtitle' => 'Reference codes used on bank advice. Add or change these from each bank\'s page under Banks.',
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.references.table')
        </section>
    </div>
@endsection
