@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank accounts',
            'subtitle' => 'SPD accounts that cheques and bank advice are issued from.',
            'action' => ['label' => 'New bank account', 'href' => route('admin.bankAccounts.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.bank_accounts.table')
        </section>
    </div>
@endsection
