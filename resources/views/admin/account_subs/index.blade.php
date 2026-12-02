@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Account subs',
            'subtitle' => 'Sub-accounts used to classify transactions.',
            'action' => ['label' => 'New account sub', 'href' => route('admin.accountSubs.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.account_subs.table')
        </section>
    </div>
@endsection
