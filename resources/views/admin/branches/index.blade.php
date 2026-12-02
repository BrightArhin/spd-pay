@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Branches',
            'subtitle' => 'Branches where SPD accounts are held.',
            'action' => ['label' => 'New branch', 'href' => route('admin.branches.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.branches.table')
        </section>
    </div>
@endsection
