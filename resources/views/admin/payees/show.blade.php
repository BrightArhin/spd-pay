@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.payees.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Payees
        </a>
        @include('layouts.page_header', ['title' => $payee->name, 'subtitle' => 'Payee details'])

        <section class="spd-form-card">
            @include('admin.payees.show_fields')
        </section>
    </div>
@endsection
