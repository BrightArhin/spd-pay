<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $chequeRecieval->id }}</p>
</div>

<!-- Receipient Name Field -->
<div class="form-group">
    {!! Form::label('receipient_name', 'Receipient Name:') !!}
    <p>{{ $chequeRecieval->receipient_name }}</p>
</div>

<!-- Phone Number Field -->
<div class="form-group">
    {!! Form::label('phone_number', 'Phone Number:') !!}
    <p>{{ $chequeRecieval->phone_number }}</p>
</div>

<!-- Receipt Number Field -->
<div class="form-group">
    {!! Form::label('receipt_number', 'Receipt Number:') !!}
    <p>{{ $chequeRecieval->receipt_number }}</p>
</div>

<!-- Transaction Id Field -->
<div class="form-group">
    {!! Form::label('transaction_id', 'Transaction Id:') !!}
    <p>{{ $chequeRecieval->transaction_id }}</p>
</div>

<!-- Date Received Field -->
<div class="form-group">
    {!! Form::label('date_received', 'Date Received:') !!}
    <p>{{ $chequeRecieval->date_received }}</p>
</div>

<!-- Created At Field -->
<div class="form-group">
    {!! Form::label('created_at', 'Created At:') !!}
    <p>{{ $chequeRecieval->created_at }}</p>
</div>

<!-- Updated At Field -->
<div class="form-group">
    {!! Form::label('updated_at', 'Updated At:') !!}
    <p>{{ $chequeRecieval->updated_at }}</p>
</div>

