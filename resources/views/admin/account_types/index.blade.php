@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Account types',
            'subtitle' => 'Top-level account classifications.',
            'action' => ['label' => 'New account type', 'href' => route('admin.accountTypes.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.account_types.table')
        </section>
    </div>
@endsection
