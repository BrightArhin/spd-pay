@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Advice register',
            'subtitle' => 'Every bank advice generated, with its signing status.',
            'action' => ['label' => 'New advice', 'href' => route('admin.advice.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.advice.table')
        </section>
    </div>
@endsection
