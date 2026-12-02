<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $receipt->id }}</p>
</div>

<!-- Account Code Id Field -->
<div class="form-group">
    {!! Form::label('account_code_id', 'Account Code Id:') !!}
    <p>{{ $receipt->account_code_id }}</p>
</div>

<!-- Payment Mode Field -->
<div class="form-group">
    {!! Form::label('payment_mode', 'Payment Mode:') !!}
    <p>{{ $receipt->payment_mode }}</p>
</div>

<!-- Cheque No Field -->
<div class="form-group">
    {!! Form::label('cheque_no', 'Cheque No:') !!}
    <p>{{ $receipt->cheque_no }}</p>
</div>

<!-- Created At Field -->
<div class="form-group">
    {!! Form::label('created_at', 'Created At:') !!}
    <p>{{ $receipt->created_at }}</p>
</div>

<!-- Updated At Field -->
<div class="form-group">
    {!! Form::label('updated_at', 'Updated At:') !!}
    <p>{{ $receipt->updated_at }}</p>
</div>

