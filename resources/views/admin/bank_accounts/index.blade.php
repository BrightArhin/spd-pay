@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank accounts',
            'subtitle' => 'SPD accounts that cheques and bank advice are issued from. Add or change these from each bank\'s page under Banks.',
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.bank_accounts.table')
        </section>
    </div>
@endsection
