<!-- Bank Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('bank_id', 'Bank Id:') !!}
    {!! Form::number('bank_id', null, ['class' => 'form-control', 'disabled']) !!}
</div>

<!-- Account Number Field -->
<div class="form-group col-sm-6">
    {!! Form::label('account_number', 'Account Number:') !!}
    {!! Form::number('account_number', null, ['class' => 'form-control','disabled']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12" style="display: none">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.bankAccounts.index') }}" class="btn btn-secondary">Cancel</a>
</div>


