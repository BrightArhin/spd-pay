<!-- Code Field -->
<div class="form-group col-sm-6">
    {!! Form::label('code', 'Code:') !!}
    {!! Form::text('code', null, ['class' => 'form-control', 'disabled']) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('increment', 'Last PV number used:') !!}
    {!! Form::number('increment', null, ['class' => 'form-control', 'min' => 0, 'step' => 1, 'required']) !!}
    @isset($pVNumbers)
        <small class="form-text text-muted">
            The next PV gets {{ (int) $pVNumbers->increment + 1 }}. Never set it lower than a PV number already issued.
        </small>
    @endisset
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12" >
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.pVNumbers.index') }}" class="btn btn-secondary">Cancel</a>
</div>
