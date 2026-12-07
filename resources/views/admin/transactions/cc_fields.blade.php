<!-- Voucher Received Date Field -->
<div class="form-group col-sm-6" id="v_date_field">
    {!! Form::label('v_date', 'Voucher Received Date:') !!}
    {!! Form::text('v_date', null, ['class' => 'form-control','id'=>'v_date', 'disabled']) !!}
</div>

<!-- Payee Id Field -->

<!-- Amount Field -->
<div class="form-group col-sm-6" id="amount_field">
    {!! Form::label('amount', 'Amount:') !!}
    {!! Form::number('amount', null, ['class' => 'form-control', 'placeholder'=>"0.00", 'name'=>'amount', 'min'=>'0', "step"=>"0.01", "pattern"=>"^\d+(?:\.\d{1,2})?$",'disabled']) !!}

</div>


<!-- Narration Field -->
<div class="form-group col-sm-6" id="narration_field">
    {!! Form::label('narration', 'Narration:') !!}
    {!! Form::text('narration', null, ['class' => 'form-control', 'value'=>"", 'id'=>"narration",'placeholder'=>'Enter Narration','disabled']) !!}
</div>




@if(Request::is('admin/transactions/*/edit'))
    <p style="display: none" id="id">{{$transaction->id}}</p>
    <p style="display: none" id="payee_name">{{$transaction->payee->name}}</p>

    <div class="form-group col-sm-6">
        {!! Form::label('payee_id', 'Payee:') !!}
        {!! Form::text('payee_id', null, ['class' => 'form-control', 'value'=>"", 'id'=>"payee_id" ,'placeholder'=>'Enter a Name','disabled']) !!}
    </div>
    <ul id="search_result">

    </ul>

    <div class="form-group col-sm-6" id="account_type_field">
        {!! Form::label('account_type_id', 'Account Type:') !!}
        <select name="account_type_id" id="account_type" class="form-control"  disabled>
            <option disabled="true" class="form-control" value="{{$transaction->account_type_id}}"
                    selected="true">{{$transaction->account_type->name}}</option>
            @foreach($account_types as $id => $name)

                <option value="{{$id}}" name="">{{$name}}</option>

            @endforeach
        </select>
    </div>

    <div class="form-group col-sm-6" id="account_sub_field">
        {!! Form::label('account_sub_id', 'Type SubCategory:') !!}
        <select name="account_sub_id" id="account_sub_id" class="form-control" disabled>
            <option disabled="true" class="form-control" value="{{$transaction->account_sub_id}}"
                    selected="true">{{$transaction->account_sub ? $transaction->account_sub->name : ''}}</option>
            @foreach($account_subs as $id => $name)

                <option value="{{$id}}" name="">{{$name}}</option>

            @endforeach
        </select>
    </div>

    <div class="form-group col-sm-6" id="bank_field">

        <div class="form-group col-sm-6" id="account_type_field">
            {!! Form::label('bank_id', 'Bank:') !!}
            <select name="bank_id" id="bank_id" class="form-control" required>
                <option disabled="true" class="form-control" value="{{$transaction->bank_id}}"  selected="true">{{$transaction->bank->name}}</option>
                 <option class="form-control" value="">Undo Selection</option>
                @foreach($banks as $id => $name)

                    <option value="{{$id}}" name="">{{$name}}</option>

                @endforeach
            </select>
        </div>
    </div>
    <div class="form-group col-sm-6" id="bank_account_field">
        <div class="form-group col-sm-6" id="account_type_field">
            {!! Form::label('branch_id', 'Branch:') !!}
            <select name="branch_id" id="branch_id" class="form-control" required>
                <option disabled="true" class="form-control" value="{{$transaction->branch_id}}" selected="true">{{$transaction->branch?$transaction->branch->name : ''}}</option>
	        <option class="form-control" value="">Undo Selection</option>
                @foreach($branches as $id => $name)

                    <option value="{{$id}}" name="">{{$name}}</option>

                @endforeach
            </select>
        </div>
    </div>

    <input type="hidden" name="id" value="{{$transaction->id}}">
    @csrf
    <div class="form-group col-sm-6" id="bank_account_field">
        <div class="form-group col-sm-6" id="account_type_field">
            {!! Form::label('bank_account_id', 'Bank Account:') !!}
            <select name="bank_account_id" id="bank_account_id" class="form-control" required>
                <option disabled="true" class="form-control" value="{{$transaction->bank_account_id}}"selected="true">{{$transaction->bank_account?$transaction->bank_account->account_number:''}}</option>
                <option class="form-control" value="">Undo Selection</option>
		@foreach($the_accounts as $id => $account_number)

                    <option value="{{$id}}" name="">{{$account_number}}</option>

                @endforeach
            </select>
        </div>
    </div>

    <div class="form-group col-sm-6" id="question_field" style="margin-left: 20px">
        @if($transaction->is_online == "NO")
        <input type="checkbox" name="is_online" id="is_online" class="form-check-input" >
        @else
        <input type="checkbox" name="is_online" id="is_online" class="form-check-input" checked>
        @endif
        <label for="is_online" class="form-check-label" style="color: #2489C5">Online Payment?</label>
    </div>




    @push('scripts')
        <script>
            $(document).ready(function () {

                let branch_id = ""
                let bank_id = ""
                $('#payee_id').val($('#payee_name').text())



                $('#bank_id').change(function(){
                    $('#branch_id').html('')
                    bank_id = $('#bank_id').val()
                    $.ajax({
                        type: "POST",
                        url: '/admin/getBankBranches',
                        data: {bank_id},
                        success: (response) => {
                            if(response.hasOwnProperty('success')){
                                $('#branch_id').append($('<option>', {
                                    value: "",
                                    text: "Select"
                                }))
                                const {branches} = response.success
                                branches.forEach(branch => {
                                    $('#branch_id').append($('<option>', {
                                        value: branch.id,
                                        text: branch.name
                                    }))
                                })
                            }

                        }
                    })
                })


                $('#branch_id').change(() => {
                    $('#bank_account_id').html('')
                     branch_id = $('#branch_id').val()

                    $.ajax({
                        type: "POST",
                        url: '/admin/getBankAccounts',
                        data: {branch_id, bank_id: $('#bank_id').val()},
                        success: (response) => {
                            if (response.hasOwnProperty('success')) {

                                $('#bank_account_id').append($('<option>', {
                                    value: "",
                                    text: "Select"
                                }))

                                const {bank_accounts} = response.success

                                console.log(bank_accounts)

                                bank_accounts.forEach(account => {
                                    $('#bank_account_id').append($('<option>', {
                                        value: account.id,
                                        text: account.account_number
                                    }))
                                })
                            }

                        }
                    })
                })

                $('#cc_transaction_edit_form').submit(function (event) {
                    event.preventDefault()
                    let is_online
                    if($('#is_online').is(':checked')){
                        is_online = "on"
                    }else{
                        is_online = "off"
                    }
                    const bank_id = $('#bank_id option:selected').val()
                    const branch_id = $('#branch_id option:selected').val()
                    const bank_account_id = $('#bank_account_id option:selected').val()
                    const id =  $('#id').text()
                    console.log(id)
                    $.ajax({
                        type: 'PATCH',
                        data : {bank_id, branch_id, bank_account_id,id,is_online},
                        url : '/admin/cc_edit_transaction',
                        error: (xhr) => {
                            const body = xhr.responseJSON || {}
                            const first = body.errors ? Object.values(body.errors)[0][0] : null
                            alertify.alert(first || body.error || body.message || 'Error Editing Transaction')
                        },
                        success: (response)=>{
                            if(response.hasOwnProperty('success')){
                                console.log(response.success)
                                window.location.replace('/admin/transactions')
                                alertify.alert(response.success)
                            }else{
                                console.log(response.error)
                                alertify.alert('Error Editing Transaction')
                            }
                        }
                    })
                })
            })
        </script>
    @endpush


@else
    <div class="form-group col-sm-6">
        {!! Form::label('payee_id', 'Payee:') !!}
        {!! Form::text('payee_id', null, ['class' => 'form-control', 'value'=>"", 'id'=>"payee_id" ,'required','placeholder'=>'Enter a Name']) !!}
    </div>
    <ul id="search_result">

    </ul>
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

            $('#transaction_form').submit(function (event) {
                event.preventDefault()
                var keyPressed = event.keyCode || event.which;
                if (keyPressed === 13) {
                    event.preventDefault();
                    return false;
                }
                const payee_id = $('#payee_id').attr('value')
                const amount = $('#amount').val()
                const narration = $('#narration').val()
                const account_type_id = $('#account_type_id').val()
                const v_date = $('#v_date').val()
                const account_sub_id = $('#account_sub_id').val()


                $.ajax({
                    type: "POST",
                    url: '/storeTransaction',
                    data: {payee_id, amount, account_sub_id, v_date, narration, account_type_id},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {
                            console.log(response.success)
                            $('#transaction_form').trigger('reset')
                            $('#payee_id').attr('value', '')
                            alertify.alert('Transaction saved Successfully');
                        } else {
                            console.log(response.error)
                            alertify.alert('Error saving transaction');
                        }
                    }
                })
            })

            $('#transaction-edit_form').submit(function (event) {
                event.preventDefault()
                const payee_id = $('#payee_id').attr('value')
                const amount = $('#amount').val()
                const narration = $('#narration').val()
                const account_type_id = $('#account_type_id option:selected').val()
                const account_sub_id = $('#account_sub_id option:selected').val()
                const date = $('#date').val()
                const id = $('#id').text()


                $.ajax({
                    type: "PATCH",
                    url: "{{Request::is('admin/transactions/*/edit') ? route('admin.transactions.update',$transaction->id) : ''}}",
                    data: {
                        id,
                        payee_id,
                        amount,
                        date,
                        account_sub_id,
                        narration,
                        account_type_id
                    },
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {
                            console.log(response.success)
                            alertify.alert('Transaction edited Successfully');
                            $('#payee_id').attr('value', '')
                            window.location.replace('/admin/transactions')
                        } else {
                            console.log(response.error)
                            alertify.alert('Error Editing Transaction');
                        }
                    }
                })
            })

            $('#search_result').on("click", ".payee-list-item", function () {
                $('#payee_id').val($(this).text())
                $('#payee_id').attr('value', $(this).attr('id'))
                $('#search_result').html("")
                $('#search_result').hide()
                $('#cheque_no_field').show()
                $("#amount_field").show()
                $("#account_type_field").show()
                $("#category_type_field").show()
                $("#v_date_field").show()
                $('#btns_field').show()
                $('#create-payee').hide()
                $("#bank_field").show()
                $('#bank_account_field').show()

            })


            let markup = "";
            $('#payee_id').keyup(function (event) {
                if (event.keyCode === 8 || event.keyCode === 46) {
                    const searchTerm = $('#payee_id').val()
                    $.ajax({
                        type: "POST",
                        url: '/findPayee',
                        data: {searchTerm},
                        success: (response) => {
                            if (response.hasOwnProperty('payee')) {
                                $('#search_result').html("")
                                $('#create-payee').hide()
                                $('#cheque_no_field').show()
                                $("#amount_field").show()
                                $("#cheque_no_field").show()
                                $("#account_type_field").show()
                                $("#category_type_field").show()
                                $("#v_date_field").show()
                                $("#bank_field").show()
                                $('#btns_field').show()
                                $('#bank_account_field').show()
                                const {payee} = response
                                if (payee.length !== 0) {
                                    let markup_1 = ""

                                    payee.forEach(payee => {
                                        markup_1 += `<li id=${payee.id} class="payee-list-item">${payee.name}</li>`
                                    })
                                    $('#search_result').removeClass("small_results")
                                    $('#search_result').addClass("search_result")
                                    $('#search_result').append(markup_1)
                                    $('#search_result').show()
                                } else {
                                    $('#search_result').removeClass("search_result")
                                    $('#search_result').addClass("small_results")
                                    $('#search_result').html("")
                                    $('#search_result').append(`<li id=${payee.id} class="payee-list-item" >${payee.name}</li>`)
                                    $('#search_result').show()
                                }

                            } else {

                                $('#search_result').html('')
                                markup = "";
                                markup += `<li  class="error-item">${response.error}</li>`
                                $('#search_result').removeClass("search_result")
                                $('#search_result').addClass("small_results")
                                $('#search_result').append(markup)
                                $('#search_result').show()
                            }

                        }


                    })
                }
            })

            $('#create-p-btn').click(function () {
                $('#transaction_form').hide()
                $('#name').val($('#payee_id').val())
                $('#payee_container').show()
            })

            $('#payee-form').submit(function (event) {
                event.preventDefault()
                $('#payee_container').hide()
                $('#create-payee').hide()
                $('#transaction_form').show()


                const name = $('#name').val()
                const phone_number = $('#p_phone_number').val()
                const phone_number_2 = $('#p_phone_number_2').val()
                const phone_number_3 = $('#p_phone_number_3').val()
                const type = $('#type').val()
                $.ajax({
                    type: "POST",
                    url: '/storePayee',
                    data: {name, phone_number, phone_number_2, phone_number_3, type},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#v_date_field').show()
                            $("#amount_field").show()
                            $("#narration_field").show()
                            $("#account_type_field").show()
                            $("#category_type_field").show()
                            $('#btns_field').show()
                            $("#bank_field").show()
                            $('#bank_account_field').show()
                            $('#search_result').hide()
                            $('#payee_id').val(response.inserted_payee.name)
                            $('#payee_id').attr('value', response.inserted_payee.id)
                            $('#search_result').html("")
                            $('#payee-form').trigger('reset')
                            alertify.alert('Payee Saved Successfully');

                        } else {

                            $('#search_result').html('')
                            markup = "";
                            markup += `<li  class="error-item">${response.error}</li>`
                            $('#search_result').removeClass("search_result")
                            $('#search_result').addClass("small_results")
                            $('#search_result').append(markup)
                            $('#search_result').show();
                            $('#create-payee').show()
                        }
                    }

                })
            })

            $('#payee_id').keyup(function () {
                const searchTerm = $('#payee_id').val()

                $.ajax({
                    type: "POST",
                    url: '/findPayee',
                    data: {searchTerm},
                    success: (response) => {
                        if (response.hasOwnProperty('payee')) {
                            $('#search_result').html("")
                            const {payee} = response
                            if (payee.length !== 0) {
                                let markup_1 = ""

                                payee.forEach(payee => {

                                    markup_1 += `<li  id=${payee.id}  class="payee-list-item">${payee.name}</li>`

                                })
                                $('#search_result').removeClass("small_results")
                                $('#search_result').addClass("search_result")
                                $('#search_result').append(markup_1)
                                $('#search_result').show()

                            } else {
                                $('#search_result').html("")
                                $('#search_result').removeClass("search_result")
                                $('#search_result').addClass('small_results')
                                $('#search_result').append(`<li id=${payee.id} class="payee-list-item">${payee.name}</li>`)
                            }

                        } else if (response.error === "No record found for the search string") {
                            $('#create-payee').show()
                            $('#cheque_no_field').hide()
                            $('#category_type_field').hide()
                            $("#amount_field").hide()
                            $('#btns_field').hide()
                            $("#bank_field").hide()
                            $('#bank_account_field').hide()
                            $('#v_date_field').hide()
                            $('#narration_field').hide()
                            $('#account_type_field').hide()
                            $('#search_result').html('')
                            markup = "";
                            markup += `<li  class="error-item">${response.error}</li>`
                            $('#search_result').removeClass('search_result')
                            $('#search_result').addClass('small_results')
                            $('#search_result').show()
                            $('#search_result').append(markup)

                        } else {
                            $('#search_result').html('')
                            markup = "";
                            markup += `<li  class="error-item">${response.error}</li>`
                            $('#search_result').show()
                            $('#search_result').removeClass('search_result')
                            $('#search_result').addClass('small_results')
                            $('#search_result').append(markup)
                        }

                    }
                })
            })


        })
    </script>
@endpush
