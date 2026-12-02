@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'PV numbers',
            'subtitle' => 'Payment voucher numbers issued for transactions. New formats are added by the administrator on each bank\'s page.',
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.p_v__numbers.table')
        </section>
    </div>
@endsection
