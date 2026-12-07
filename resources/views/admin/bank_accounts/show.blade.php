@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.bankAccounts.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank accounts
        </a>
        @include('layouts.page_header', ['title' => $bankAccount->account_number, 'subtitle' => 'Bank account details'])

        <section class="spd-form-card">
            @include('admin.bank_accounts.show_fields')
        </section>
    </div>
@endsection
