@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'PV numbers',
            'subtitle' => 'Payment voucher numbers issued for transactions.',
            'action' => ['label' => 'New PV number', 'href' => route('admin.pVNumbers.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.p_v__numbers.table')
        </section>
    </div>
@endsection
