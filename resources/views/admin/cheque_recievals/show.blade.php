@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.chequeRecievals.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Cheque collection
        </a>
        @include('layouts.page_header', ['title' => 'Cheque collected', 'subtitle' => 'Cheque collection details'])

        <section class="spd-form-card">
            @include('admin.cheque_recievals.show_fields')
        </section>
    </div>
@endsection
