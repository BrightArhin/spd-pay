@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Transactions',
            'subtitle' => 'Payments recorded for processing through bank advice.',
            'action' => ['label' => 'New transaction', 'href' => route('admin.transactions.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.transactions._filters')
            @include('admin.transactions.table')
        </section>
    </div>
@endsection
