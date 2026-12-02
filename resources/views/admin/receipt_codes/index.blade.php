@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Receipt codes',
            'subtitle' => 'Account codes that receipts are posted to.',
            'action' => ['label' => 'New receipt code', 'href' => route('admin.receiptCodes.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.receipt_codes.table')
        </section>
    </div>
@endsection
