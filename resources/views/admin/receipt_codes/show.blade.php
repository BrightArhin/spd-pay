@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.receiptCodes.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipt codes
        </a>
        @include('layouts.page_header', ['title' => $receiptCodes->name, 'subtitle' => 'Receipt code details'])

        <section class="spd-form-card">
            @include('admin.receipt_codes.show_fields')
        </section>
    </div>
@endsection
