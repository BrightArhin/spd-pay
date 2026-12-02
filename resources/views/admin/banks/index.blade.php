@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Banks',
            'subtitle' => 'Banks SPD holds accounts with. Open a bank to manage its branches, accounts and contacts.',
            'action' => ['label' => 'New bank', 'href' => route('admin.banks.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.banks.table')
        </section>
    </div>
@endsection
