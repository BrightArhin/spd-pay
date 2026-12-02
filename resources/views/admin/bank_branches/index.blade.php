@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank branches',
            'subtitle' => 'Branches of the banks SPD works with.',
            'action' => ['label' => 'New bank branch', 'href' => route('admin.bankBranches.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.bank_branches.table')
        </section>
    </div>
@endsection
