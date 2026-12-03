<!-- Voucher Received Date Field -->
<div class="form-group col-sm-6" id="v_date_field">
    {!! Form::label('v_date', 'Voucher Received Date:') !!}
    {!! Form::text('v_date', null, ['class' => 'form-control','id'=>'v_date']) !!}
</div>

<!-- Payee Id Field -->




<!-- Amount Field -->
<div class="form-group col-sm-6" id="amount_field">
    {!! Form::label('amount', 'Amount:') !!}
    {!! Form::number('amount', null, ['class' => 'form-control', 'placeholder'=>"0.00", 'required', 'name'=>'amount', 'min'=>'0', "step"=>"0.01", "pattern"=>"^\d+(?:\.\d{1,2})?$"]) !!}

</div>


<!-- Narration Field -->
<div class="form-group col-sm-6" id="narration_field">
    {!! Form::label('narration', 'Narration:') !!}
    {!! Form::text('narration', null, ['class' => 'form-control', 'value'=>"", 'id'=>"narration",'placeholder'=>'Enter Narration']) !!}
</div>








@if(Request::is('admin/transactions/*/edit'))
    <p style="display: none" id="id">{{$transaction->id}}</p>
    @include('admin.transactions._payee_field', ['payee' => $transaction->payee])
    
   <div class="form-group col-sm-6" id="cheque_no_field">
        {!! Form::label('cheque_no', 'Cheque No:') !!}
        {!! Form::text('cheque_no', null, ['class' => 'form-control']) !!}
    </div>

     <div class="form-group col-sm-6" id="date_field">
            {!! Form::label('date', 'Cheque Date:') !!}
            {!! Form::text('date', null, ['class' => 'form-control','id'=>'date']) !!}
        </div>

      @push('scripts')
            <script type="text/javascript">
                $('#date').datetimepicker({
                    format: 'YYYY-MM-DD',
                    useCurrent: true,
                    icons: {
                        up: "icon-arrow-up-circle icons font-2xl",
                        down: "icon-arrow-down-circle icons font-2xl"
                    },
                    sideBySide: true
                })
            </script>
    @endpush    

    <div class="form-group col-sm-6" id="amount_field">
        {!! Form::label('amount', 'Amount:') !!}
        {!! Form::number('amount', null, ['class' => 'form-control', 'placeholder'=>"0.00", 'required', 'name'=>'amount', 'min'=>'0', "step"=>"0.01", "pattern"=>"^\d+(?:\.\d{1,2})?$"]) !!}

    </div>


    <div class="form-group col-sm-6" id="account_type_field">
        {!! Form::label('account_type_id', 'Account Type:') !!}
        <select name="account_type_id" id="account_type" class="form-control" required>
            <option disabled="true" class="form-control" value="{{$transaction->account_type_id}}"
                    selected="true">{{$transaction->account_type->name}}</option>
            @foreach($account_types as $id => $name)

                <option value="{{$id}}" name="">{{$name}}</option>

            @endforeach
        </select>
    </div>


    <div class="form-group col-sm-6" id="account_type_field">
        {!! Form::label('account_sub_id', 'Type SubCategory:') !!}
        <select name="account_sub_id" id="account_sub_id" class="form-control" required>
            <option disabled="true" class="form-control" value="{{$transaction->account_sub_id}}"
                    selected="true">{{$transaction->sub ? $transaction->account_sub->name:""}}</option>
            @foreach($account_subs as $id => $name)

                <option value="{{$id}}" name="">{{$name}}</option>

            @endforeach
        </select>
    </div>



@else
    @include('admin.transactions._payee_field')
    <!-- Account Types Field -->
    <div class="form-group col-sm-6" id="category_type_field">
        {!! Form::label('account_type_id', 'Account Type :') !!}
        {!! Form::select('account_type_id', $account_types, '',  ['class' => 'form-control', 'placeholder'=>'Please Select ...']) !!}
    </div>

    <div class="form-group col-sm-6" id="account_type_field">
        {!! Form::label('account_sub_id', 'Type SubCategory :') !!}
        <select name="account_sub_id" id="account_sub_id" class="form-control"></select>
    </div>

@endif




@push('scripts')
    <script type="text/javascript">
        $('#v_date').datetimepicker({
            format: 'YYYY-MM-DD',
            useCurrent: true,
            icons: {
                up: "icon-arrow-up-circle icons font-2xl",
                down: "icon-arrow-down-circle icons font-2xl"
            },
            sideBySide: true
        })
    </script>
@endpush


<!-- Submit Field -->
<div class="form-group col-sm-12" id="btns_field">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.transactions.index') }}" class="btn btn-secondary">Cancel</a>
</div>


<div class="toast" id="successToast" style="position: absolute; top: 50%; right: 50%;">
    <div class="toast-header">
        <strong class="mr-auto"><i class="fa fa-grav"></i> Transaction Status!</strong>
        <small>now</small>
        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="toast-body">
        <div id="success_message"></div>
    </div>
</div>

<div class="toast" id="errorToast" style="position: absolute; top: 80px; right: 10px;">
    <div class="toast-header">
        <strong class="mr-auto"><i class="fa fa-grav"></i> Error!</strong>
        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="toast-body">
        <div id="error_message"></div>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('#account_type_id').change(() => {
                const account_type = $('#account_type_id option:selected').val()
                $.ajax({
                    type: 'POST',
                    url: '/getAccountSub',
                    data: {account_type},
                    success: (response) => {
                        $('#account_sub_id').append($('<option>', {
                            value: "",
                            text: "Select"
                        }))
                        const {account_subs} = response.success
                        account_subs.forEach(subs => {
                            $('#account_sub_id').append($('<option>', {
                                value: subs.id,
                                text: subs.name
                            }))
                        })
                    }
                })
            })
            $(window).keydown(function(event){
                if(event.keyCode == 13) {
                    event.preventDefault();
                    return false;
                }
            });



            $('#fd_transaction-edit_form').submit(function (event) {
                event.preventDefault()
                const payee_id = $('#payee_id').attr('value')
                const cheque_no = $('#cheque_no').val()
                const amount = $('#amount').val()
                const narration = $('#narration').val()
                const account_type_id = $('#account_type_id option:selected').val()
                const account_sub_id = $('#account_sub_id option:selected').val()
                const date = $('#date').val()
                const id = $('#id').text()


                $.ajax({
                    type: "POST",
                    url: "/admin/fd_edit_transaction",
                    error: (xhr) => {
                        const body = xhr.responseJSON || {}
                        const first = body.errors ? Object.values(body.errors)[0][0] : null
                        alertify.alert(first || body.error || body.message || 'Error Editing Transaction')
                    },
                    data: {
                        id,
                        payee_id,
                        cheque_no,
                        amount,
                        date,
                        account_sub_id,
                        narration,
                        account_type_id
                    },
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {
                            console.log(response.success)
                            $('#payee_id').attr('value', '')
                            window.location.replace('/admin/transactions')
                            alertify.alert('Transaction edited Successfully');
                        } else {
                            console.log(response.error)
                            alertify.alert('Error Editing Transaction');
                        }
                    }
                })
            })

        })
    </script>
@endpush
