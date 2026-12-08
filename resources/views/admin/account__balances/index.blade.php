@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Account balances',
            'subtitle' => 'Opening balances, transfers, interest, receipts, charges and payments for each bank account.',
            'action' => ['label' => 'New entry', 'href' => route('admin.accountBalances.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.account__balances.table')
        </section>
    </div>
@endsection
