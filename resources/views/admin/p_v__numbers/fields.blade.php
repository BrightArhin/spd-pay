<!-- Code Field -->
<div class="form-group col-sm-6">
    {!! Form::label('code', 'Code:') !!}
    {!! Form::text('code', null, ['class' => 'form-control', 'disabled']) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('increment', 'Last Number:') !!}
    {!! Form::number('increment', null, ['class' => 'form-control']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12" >
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.pVNumbers.index') }}" class="btn btn-secondary">Cancel</a>
</div>
