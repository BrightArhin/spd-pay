<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $accountSub->id }}</p>
</div>

<!-- Name Field -->
<div class="form-group">
    {!! Form::label('name', 'Name:') !!}
    <p>{{ $accountSub->name }}</p>
</div>

<!-- Account Type Id Field -->
<div class="form-group">
    {!! Form::label('account_type_id', 'Account Type Id:') !!}
    <p>{{ $accountSub->account_type_id }}</p>
</div>

<!-- Created At Field -->
<div class="form-group">
    {!! Form::label('created_at', 'Created At:') !!}
    <p>{{ $accountSub->created_at }}</p>
</div>

<!-- Updated At Field -->
<div class="form-group">
    {!! Form::label('updated_at', 'Updated At:') !!}
    <p>{{ $accountSub->updated_at }}</p>
</div>

