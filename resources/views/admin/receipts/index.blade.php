@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Receipts',
            'subtitle' => 'Money received and receipted by SPD.',
            'action' => ['label' => 'New receipt', 'href' => route('admin.receipts.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.receipts.table')
        </section>
    </div>
@endsection
