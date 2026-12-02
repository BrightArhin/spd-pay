<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $accountBalance->id }}</p>
</div>

<!-- Bank Account Id Field -->
<div class="form-group">
    {!! Form::label('bank_account_id', 'Bank Account Id:') !!}
    <p>{{ $accountBalance->bank_account_id }}</p>
</div>

<!-- Prev Balance Field -->
<div class="form-group">
    {!! Form::label('prev_balance', 'Prev Balance:') !!}
    <p>{{ $accountBalance->prev_balance }}</p>
</div>

<!-- Trans Type Field -->
<div class="form-group">
    {!! Form::label('trans_type', 'Trans Type:') !!}
    <p>{{ $accountBalance->trans_type }}</p>
</div>

<!-- Amount Field -->
<div class="form-group">
    {!! Form::label('amount', 'Amount:') !!}
    <p>{{ $accountBalance->amount }}</p>
</div>

<!-- Current Balance Field -->
<div class="form-group">
    {!! Form::label('current_balance', 'Current Balance:') !!}
    <p>{{ $accountBalance->current_balance }}</p>
</div>

