{{-- Validation errors at the top of a form page, in the SPD style. --}}
@if(isset($errors) && $errors->any())
    <div class="spd-form-alert" role="alert">
        <i class="material-icons" aria-hidden="true">error_outline</i>
        @if($errors->count() === 1)
            <span>{{ $errors->first() }}</span>
        @else
            <div>
                <span>Please check the following:</span>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
