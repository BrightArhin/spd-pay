@extends('layouts.app')

@section('content')
    <div class="spd-page sig-page">
        @include('layouts.page_header', [
            'title' => 'My signature',
            'subtitle' => 'Used whenever you sign bank advice. It stays yours if your role changes.',
        ])

        @include('flash::message')

        <form method="POST" action="{{ route('mySignature.store') }}" enctype="multipart/form-data" class="sig-card">
            @csrf
            @include('admin.signatures._upload', ['current' => $user->activeSignature])

            <div class="spd-form-actions">
                <button type="submit" class="btn btn-primary"><i class="material-icons" aria-hidden="true">check</i> {{ $user->activeSignature ? 'Replace my signature' : 'Save my signature' }}</button>
            </div>
        </form>

        @if($history->isNotEmpty())
            <section class="sig-card sig-history">
                <h2>Earlier signatures</h2>
                <p>Kept so advice you signed before still shows the signature you used at the time.</p>
                <div class="sig-history__list">
                    @foreach($history as $old)
                        <figure>
                            <img class="sig-thumb" src="{{ $old->imageUrl() }}" alt="Earlier signature">
                            <figcaption>Replaced {{ $old->updated_at->format('j M Y') }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
