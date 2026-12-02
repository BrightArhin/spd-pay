@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Branches',
            'subtitle' => 'Branches where SPD accounts are held. Add or change these from each bank\'s page under Banks.',
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.branches.table')
        </section>
    </div>
@endsection
