<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}
</div>

<!-- Phone Number Field -->
<div class="form-group col-sm-6">
    {!! Form::label('phone_number', 'Phone Number:') !!}
    {!! Form::number('phone_number', null, ['class' => 'form-control']) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('phone_number_2', 'Phone Number 2 [Optional]:') !!}
    {!! Form::number('phone_number_2', null, ['class' => 'form-control']) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('phone_number_3', 'Phone Number 3 [Optional]:') !!}
    {!! Form::number('phone_number_3', null, ['class' => 'form-control']) !!}
</div>

<!-- Type Field -->
<div class="form-group col-sm-6">
    {!! Form::label('type', 'Type:') !!}
    {!! Form::select('type', ['STAFF' => 'Staff', 'COMPANY' => 'Company', 'INDIVIDUAL'=>'Individual','ORGANIZATION'=>'Organization'], null, ['class' => 'form-control']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.payees.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@if(\Illuminate\Support\Facades\Session::get('duplicateerror'))
    <p style="color: red">{{\Illuminate\Support\Facades\Session::get('duplicateerror')}}</p>
@endif
