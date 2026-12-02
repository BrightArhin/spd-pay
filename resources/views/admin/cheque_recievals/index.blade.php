@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Cheque collection',
            'subtitle' => 'Cheques collected by payees: who received them, and when.',
            'action' => ['label' => 'Record collection', 'href' => route('admin.chequeRecievals.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.cheque_recievals.table')
        </section>
    </div>
@endsection
