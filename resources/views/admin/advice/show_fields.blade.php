<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $advice->id }}</p>
</div>

<!-- Bank Id Field -->
<div class="form-group">
    {!! Form::label('bank_id', 'Bank Id:') !!}
    <p>{{ $advice->bank_id }}</p>
</div>

<!-- Bank Account Id Field -->
<div class="form-group">
    {!! Form::label('bank_account_id', 'Bank Account Id:') !!}
    <p>{{ $advice->bank_account_id }}</p>
</div>

<!-- Branch Id Field -->
<div class="form-group">
    {!! Form::label('branch_id', 'Branch Id:') !!}
    <p>{{ $advice->branch_id }}</p>
</div>

<!-- From Date Field -->
<div class="form-group">
    {!! Form::label('from_date', 'From Date:') !!}
    <p>{{ $advice->from_date }}</p>
</div>

<!-- To Date Field -->
<div class="form-group">
    {!! Form::label('to_date', 'To Date:') !!}
    <p>{{ $advice->to_date }}</p>
</div>

<!-- Status Field -->
<div class="form-group">
    {!! Form::label('status', 'Status:') !!}
    <p>{{ $advice->status }}</p>
</div>

<!-- Cashier Sign Id Field -->
<div class="form-group">
    {!! Form::label('cashier_sign_id', 'Cashier Sign Id:') !!}
    <p>{{ $advice->cashier_sign_id }}</p>
</div>

<!-- Director Sign Id Field -->
<div class="form-group">
    {!! Form::label('director_sign_id', 'Director Sign Id:') !!}
    <p>{{ $advice->director_sign_id }}</p>
</div>

