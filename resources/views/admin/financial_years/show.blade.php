@extends('layouts.app')

@section('content')
    <div class="spd-page spd-form-page">
        <a href="{{ route('admin.financialYears.index') }}" class="spd-back">
            <i class="material-icons" aria-hidden="true">arrow_back</i> Financial years
        </a>
        @include('layouts.page_header', ['title' => 'Financial year ' . $financialYear->start . '–' . $financialYear->end, 'subtitle' => 'Financial year details'])

        <section class="spd-form-card">
            @include('admin.financial_years.show_fields')
        </section>
    </div>
@endsection
