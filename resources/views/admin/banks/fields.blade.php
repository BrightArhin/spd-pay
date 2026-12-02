<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id'=>'bank_submit']) !!}
    <a href="{{ route('admin.banks.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function () {
            $('#bank_submit').click(function(){
                $(this).prop('disabled', true)
                $('#bank_form').submit()
            })
        })
    </script>
@endpush

