<!-- File Path Field -->
@if(Request::is('admin/signatures/*/edit'))
<div class="form-group col-sm-6">
    {!! Form::label('file_path', 'Upload Signature:') !!}
    {!! Form::file('file', null, ['class' => 'form-control', 'name'=>'file', 'required']) !!}
</div>
@else
    <div class="form-group col-sm-6">
        {!! Form::label('file_path', 'Upload Signature:') !!}
        {!! Form::file('file', null, ['class' => 'form-control', 'name'=>'file', 'required']) !!}
    </div>

    <div class="form-group col-sm-6">
        {!! Form::label('ddf', 'Dep. Dir Finance Signature:') !!}
        {!! Form::radio('designation', 'ddf', true) !!}
    </div>

    <div class="form-group col-sm-6">
        {!! Form::label('ccf', 'Chief Cashier Signature:    ') !!}
        {!! Form::radio('designation', 'ccf') !!}
    </div>


    <em class="sig_text" id="account_hint">NOTE***** Be sure you are uploading the right signature for the right position</em>

@endif



<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id'=>'signature_submit']) !!}
    <a href="{{ route('admin.signatures.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function(){
            $('#signature_submit').click(function(){
                $(this).prop('disabled', true)
                $('#signature_form').submit()
            })
        })
    </script>
@endpush
