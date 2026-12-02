<!-- Last Increment Field -->
<div class="form-group col-sm-6">
    {!! Form::label('last_increment', 'Last Increment:') !!}
    {!! Form::number('last_increment', null, ['class' => 'form-control']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.receiptIncrements.index') }}" class="btn btn-secondary">Cancel</a>
</div>
