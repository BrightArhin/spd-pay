@extends('layouts.app')

@php
    $chosen = $users->firstWhere('id', old('user_id', $selected));
@endphp

@section('content')
    <div class="spd-page sig-page">
        <a href="{{ route('admin.signatures.index') }}" class="spd-back"><i class="material-icons" aria-hidden="true">arrow_back</i> Signatures</a>
        @include('layouts.page_header', [
            'title' => 'Upload signature',
            'subtitle' => 'The signature belongs to the person, so it keeps working if their role changes.',
        ])

        <form method="POST" action="{{ route('admin.signatures.store') }}" enctype="multipart/form-data" class="sig-card">
            @csrf
            <div class="spd-form-field">
                <label for="user_id">Person</label>
                <select name="user_id" id="user_id" class="form-control" required>
                    <option value="">Select a user</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @if($chosen && $chosen->id === $user->id) selected @endif>
                            {{ $user->name }} · {{ optional($user->role)->name ?? 'No role' }}{{ $user->activeSignature ? ' · has a signature' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('user_id')<p class="sig-error">{{ $message }}</p>@enderror
            </div>

            @include('admin.signatures._upload', ['current' => optional($chosen)->activeSignature])

            <div class="spd-form-actions">
                <a href="{{ route('admin.signatures.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="material-icons" aria-hidden="true">check</i> Save signature</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // Switching person reloads to show their current signature.
        $('#user_id').on('change', function () {
            if (this.value) window.location = '{{ route('admin.signatures.create') }}?user_id=' + this.value;
        });
    </script>
@endpush
