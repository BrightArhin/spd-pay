@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Account balances',
            'subtitle' => 'Deposits, transfers, receipts and charges against each bank account.',
            'action' => ['label' => 'New entry', 'href' => route('admin.accountBalances.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.account__balances.table')
        </section>
    </div>
@endsection
