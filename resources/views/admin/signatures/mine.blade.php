@extends('layouts.app')

@section('content')
    @php $current = $user->activeSignature; @endphp
    <div class="spd-page sig-page">
        @include('layouts.page_header', [
            'title' => 'My signature',
            'subtitle' => 'Used whenever you sign bank advice. It stays yours if your role changes.',
            'action' => $isAdmin
                ? ['label' => $current ? 'Replace signature' : 'Upload signature', 'href' => route('admin.signatures.create', ['user_id' => $user->id])]
                : null,
        ])

        @include('flash::message')

        <section class="sig-card">
            <div class="sig-pad">
                @if($current)
                    <img src="{{ $current->imageUrl() }}" alt="Your signature" class="sig-pad__img">
                @else
                    <span class="sig-pad__empty">No signature on file</span>
                @endif
            </div>

            @if($current)
                <p class="sig-meta">
                    <i class="material-icons" aria-hidden="true">verified</i>
                    Uploaded {{ $current->created_at->format('j M Y') }}
                    @if($current->uploader) by {{ $current->uploader->name }} @endif
                </p>
            @endif

            <p class="sig-note">
                <i class="material-icons" aria-hidden="true">lock</i>
                @if($isAdmin)
                    Signatures are managed under <a href="{{ route('admin.signatures.index') }}">Signatures</a>.
                @elseif($current)
                    Only the administrator can change signatures. Ask them if yours needs replacing.
                @else
                    You can't sign bank advice until the administrator uploads your signature.
                @endif
            </p>
        </section>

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
