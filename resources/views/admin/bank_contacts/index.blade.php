@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Bank contact list',
            'subtitle' => 'People to contact at each bank.',
            'action' => ['label' => 'New contact', 'href' => route('admin.bankContacts.create')],
        ])

        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card">
            @include('admin.bank_contacts.table')
        </section>
    </div>
@endsection
