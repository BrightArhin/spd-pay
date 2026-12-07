@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.branches.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Branches
        </a>
        @include('layouts.page_header', ['title' => $branch->name, 'subtitle' => 'Branch details'])

        <section class="spd-form-card">
            @include('admin.branches.show_fields')
        </section>
    </div>
@endsection
