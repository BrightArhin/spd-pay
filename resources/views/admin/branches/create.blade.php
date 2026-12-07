@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.branches.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Branches
        </a>
        @include('layouts.page_header', ['title' => 'New branch'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::open(['route' => 'admin.branches.store','id'=>'branch_form']) !!}
                @include('admin.branches.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
