@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Payees',
            'subtitle' => 'Staff, companies and individuals SPD pays.',
            'action' => ['label' => 'New payee', 'href' => route('admin.payees.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.payees.table')
        </section>
    </div>
@endsection
