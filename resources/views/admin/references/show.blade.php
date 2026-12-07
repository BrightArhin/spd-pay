@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.references.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Reference formats
        </a>
        @include('layouts.page_header', ['title' => $references->code, 'subtitle' => 'Reference format details'])

        <section class="spd-form-card">
            @include('admin.references.show_fields')
        </section>
    </div>
@endsection
