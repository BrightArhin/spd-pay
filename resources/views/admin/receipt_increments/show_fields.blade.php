<!-- Id Field -->
<div class="form-group">
    {!! Form::label('id', 'Id:') !!}
    <p>{{ $receiptIncrement->id }}</p>
</div>

<!-- Last Increment Field -->
<div class="form-group">
    {!! Form::label('last_increment', 'Last Increment:') !!}
    <p>{{ $receiptIncrement->last_increment }}</p>
</div>

<!-- Created At Field -->
<div class="form-group">
    {!! Form::label('created_at', 'Created At:') !!}
    <p>{{ $receiptIncrement->created_at }}</p>
</div>

<!-- Updated At Field -->
<div class="form-group">
    {!! Form::label('updated_at', 'Updated At:') !!}
    <p>{{ $receiptIncrement->updated_at }}</p>
</div>

