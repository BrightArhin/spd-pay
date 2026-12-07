@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.bankBranches.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank branches
        </a>
        @include('layouts.page_header', ['title' => 'Bank branch', 'subtitle' => 'Bank branch details'])

        <section class="spd-form-card">
            @include('admin.bank_branches.show_fields')
        </section>
    </div>
@endsection
