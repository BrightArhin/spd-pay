@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountBalances.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account balances
        </a>
        @include('layouts.page_header', ['title' => 'Ledger entry', 'subtitle' => 'Ledger entry details'])

        <section class="spd-form-card">
            @include('admin.account__balances.show_fields')
        </section>
    </div>
@endsection
