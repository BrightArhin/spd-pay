@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountSubs.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account subs
        </a>
        @include('layouts.page_header', ['title' => $accountSub->name, 'subtitle' => 'Account sub details'])

        <section class="spd-form-card">
            @include('admin.account_subs.show_fields')
        </section>
    </div>
@endsection
