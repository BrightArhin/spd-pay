<!-- Bank Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('bank_id', 'Bank Id:') !!}
    {!! Form::number('bank_id', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- Bank Account Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('bank_account_id', 'Bank Account Id:') !!}
    {!! Form::number('bank_account_id', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- Branch Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('branch_id', 'Branch Id:') !!}
    {!! Form::number('branch_id', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- From Date Field -->
<div class="form-group col-sm-6">
    {!! Form::label('from_date', 'From Date:') !!}
    {!! Form::text('from_date', null, ['class' => 'form-control','id'=>'from_date',"disabled"]) !!}
</div>

@push('scripts')
   <script type="text/javascript">
           $('#from_date').datetimepicker({
               format: 'YYYY-MM-DD HH:mm:ss',
               useCurrent: true,
               icons: {
                   up: "icon-arrow-up-circle icons font-2xl",
                   down: "icon-arrow-down-circle icons font-2xl"
               },
               sideBySide: true
           })
       </script>
@endpush


<!-- To Date Field -->
<div class="form-group col-sm-6">
    {!! Form::label('to_date', 'To Date:') !!}
    {!! Form::text('to_date', null, ['class' => 'form-control','id'=>'to_date',"disabled"]) !!}
</div>

@push('scripts')
   <script type="text/javascript">
           $('#to_date').datetimepicker({
               format: 'YYYY-MM-DD HH:mm:ss',
               useCurrent: true,
               icons: {
                   up: "icon-arrow-up-circle icons font-2xl",
                   down: "icon-arrow-down-circle icons font-2xl"
               },
               sideBySide: true
           })
       </script>
@endpush


<!-- Status Field -->
<div class="form-group col-sm-6">
    {!! Form::label('status', 'Status:') !!}
    {!! Form::text('status', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- Cashier Sign Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('cashier_sign_id', 'Cashier Sign Id:') !!}
    {!! Form::text('cashier_sign_id', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- Director Sign Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('director_sign_id', 'Director Sign Id:') !!}
    {!! Form::text('director_sign_id', null, ['class' => 'form-control',"disabled"]) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12" style="display:none" >
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.advice.index') }}" class="btn btn-secondary">Cancel</a>
</div>
