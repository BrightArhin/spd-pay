<!-- Account type -->
<div class="form-group col-sm-6">
    {!! Form::label('account_type_id', 'Account type:') !!}
    {!! Form::select('account_type_id', $accountTypes, null, ['class' => 'form-control', 'placeholder' => 'Select an account type', 'required']) !!}
</div>

<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control', 'required', 'maxlength' => 150]) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.accountSubs.index') }}" class="btn btn-secondary">Cancel</a>
</div>
