@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'References',
            'subtitle' => 'Reference codes used on bank advice.',
            'action' => ['label' => 'New reference', 'href' => route('admin.references.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.references.table')
        </section>
    </div>
@endsection
