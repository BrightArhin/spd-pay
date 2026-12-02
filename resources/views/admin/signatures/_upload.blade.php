{{-- File picker with live preview. Expects $current (UserSignature|null). --}}
<div class="sig-upload">
    <div class="sig-pad">
        @if(!empty($current))
            <img src="{{ $current->imageUrl() }}" alt="Current signature" class="sig-pad__img" id="sig_preview">
        @else
            <img alt="" class="sig-pad__img" id="sig_preview" hidden>
            <span class="sig-pad__empty" id="sig_empty">No signature yet</span>
        @endif
    </div>
    <label class="sig-file">
        <input type="file" name="file" id="sig_file" accept="image/png,image/jpeg" required>
        <i class="material-icons" aria-hidden="true">upload_file</i>
        <span id="sig_file_name">{{ !empty($current) ? 'Choose a new image' : 'Choose an image' }}</span>
    </label>
    <p class="sig-help">PNG or JPG, at least 120 × 40 px, up to 2 MB. A dark signature on a white or transparent background prints best.</p>
    @error('file')
        <p class="sig-error" role="alert">{{ $message }}</p>
    @enderror
</div>

@push('scripts')
    <script>
        $('#sig_file').on('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            $('#sig_file_name').text(file.name);
            const reader = new FileReader();
            reader.onload = e => { $('#sig_preview').attr('src', e.target.result).prop('hidden', false); $('#sig_empty').remove(); };
            reader.readAsDataURL(file);
        });
    </script>
@endpush
