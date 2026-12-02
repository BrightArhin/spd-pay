<!-- Bank Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('bank_id', 'Bank Id:') !!}
    {!! Form::number('bank_id', null, ['class' => 'form-control', 'disabled']) !!}
</div>

<!-- Contact Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('contact_id', 'Contact Id:') !!}
    {!! Form::number('contact_id', null, ['class' => 'form-control', 'disabled']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12" style="display: none">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.bankContacts.index') }}" class="btn btn-secondary">Cancel</a>
</div>
