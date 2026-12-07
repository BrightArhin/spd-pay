@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.accountSubs.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Account subs
        </a>
        @include('layouts.page_header', ['title' => 'Edit account sub'])
        @include('layouts.form_errors')

        <section class="spd-form-card">
            {!! Form::model($accountSub, ['route' => ['admin.accountSubs.update', $accountSub->id], 'method' => 'patch']) !!}
                @include('admin.account_subs.fields')
            {!! Form::close() !!}
        </section>
    </div>
@endsection
