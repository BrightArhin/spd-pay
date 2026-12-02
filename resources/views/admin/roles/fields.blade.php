<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id'=>'roles_submit']) !!}
    <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function(){
            //$('#roles_submit').click(function(){
              //  $(this).prop('disabled', true)
                //$('#roles_form').submit()
            })
        })
    </script>
@endpush
