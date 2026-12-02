@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Receipt numbering',
            'subtitle' => 'Sequence used to number new receipts.',
            'action' => ['label' => 'New sequence', 'href' => route('admin.receiptIncrements.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.receipt_increments.table')
        </section>
    </div>
@endsection
