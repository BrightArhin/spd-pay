@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.receiptIncrements.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Receipt numbering
        </a>
        @include('layouts.page_header', ['title' => 'Receipt numbering', 'subtitle' => 'Receipt numbering details'])

        <section class="spd-form-card">
            @include('admin.receipt_increments.show_fields')
        </section>
    </div>
@endsection
