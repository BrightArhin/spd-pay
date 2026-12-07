@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.bankBranches.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Bank branches
        </a>
        @include('layouts.page_header', ['title' => 'Edit bank branch'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($bankBranch, ['route' => ['admin.bankBranches.update', $bankBranch->id], 'method' => 'patch']) !!}
                @include('admin.bank_branches.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
