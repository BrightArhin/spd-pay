@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.pVNumbers.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> PV numbers
        </a>
        @include('layouts.page_header', ['title' => $pVNumbers->code, 'subtitle' => 'PV number format details'])

        <section class="spd-form-card">
            @include('admin.p_v__numbers.show_fields')
        </section>
    </div>
@endsection
