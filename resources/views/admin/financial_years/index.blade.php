@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Financial years',
            'subtitle' => 'Financial years used for balances and reports.',
            'action' => ['label' => 'New financial year', 'href' => route('admin.financialYears.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.financial_years.table')
        </section>
    </div>
@endsection
