@extends('layouts.app')

@section('content')
    <div class="spd-page">
        @include('layouts.page_header', [
            'title' => 'Signatures',
            'subtitle' => 'Each person signs bank advice with their own signature, whatever role they hold.',
            'action' => ['label' => 'Upload signature', 'href' => route('admin.signatures.create')],
        ])

        @include('flash::message')

        {{-- Always rendered so the modal can refresh it after an upload or removal. --}}
        <div data-spd-refresh="signature-status">
            @if($missing)
                <div class="sig-banner" role="status">
                    <i class="material-icons" aria-hidden="true">draw</i>
                    {{ $missing }} {{ \Illuminate\Support\Str::plural('signer', $missing) }} can't sign bank advice yet because no signature is on file.
                </div>
            @endif
        </div>

        <section class="spd-table-card" data-spd-list>
            <div class="spd-table-toolbar spd-table-toolbar--search">
                @include('layouts.list_search', ['placeholder' => 'Search name, email or role…'])
            </div>
            <div id="signature_list" data-spd-list-body data-spd-refresh="signature-list">
            @if($users->count())
            <table class="table sig-table">
                <thead>
                <tr><th>User</th><th>Role</th><th>Signature</th><th>Updated</th><th></th></tr>
                </thead>
                <tbody>
                @foreach($users as $user)
                    @php
                        $sig = $user->activeSignature;
                        $isSigner = in_array(optional($user->role)->name, \App\Http\Controllers\Admin\SignaturesController::signerRoles(), true);
                    @endphp
                    <tr>
                        <td><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></td>
                        <td>
                            {{ optional($user->role)->name ?? '—' }}
                            @if($isSigner)<span class="spd-pill spd-pill--green sig-signer">Signs advice</span>@endif
                        </td>
                        <td>
                            @if($sig)
                                <img class="sig-thumb" src="{{ $sig->imageUrl() }}" alt="Signature of {{ $user->name }}">
                            @elseif($isSigner)
                                <span class="spd-pill spd-pill--gold">Missing</span>
                            @else
                                <span class="sig-none">—</span>
                            @endif
                        </td>
                        <td>
                            @if($sig)
                                {{ $sig->updated_at->format('j M Y') }}
                                <small>by {{ optional($sig->uploader)->id === $user->id ? 'themselves' : (optional($sig->uploader)->name ?? 'system') }}</small>
                            @else
                                —
                            @endif
                        </td>
                        <td class="sig-actions">
                            <a href="{{ route('admin.signatures.create', ['user_id' => $user->id]) }}" class="btn btn-sm btn-outline-primary" data-spd-modal="{{ $sig ? 'Replace' : 'Upload' }} signature · {{ $user->name }}">{{ $sig ? 'Replace' : 'Upload' }}</a>
                            @if($sig)
                                <form method="POST" action="{{ route('admin.signatures.destroy', $sig->id) }}" onsubmit="return confirm('Remove {{ addslashes($user->name) }}\'s signature? Advice they already signed keeps it.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-ghost-danger" title="Remove signature" aria-label="Remove signature"><i class="fa fa-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @else
                <p class="spd-empty"><i class="material-icons" aria-hidden="true">search_off</i>No users match “{{ $term }}”.</p>
            @endif
            {{ $users->links('layouts.pagination') }}
            </div>
        </section>
    </div>
@endsection
