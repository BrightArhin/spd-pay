@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountTypes.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account types
        </a>
        @include('layouts.page_header', ['title' => $accountType->name, 'subtitle' => 'Account type details'])

        <section class="spd-form-card">
            @include('admin.account_types.show_fields')
        </section>
    </div>
@endsection
