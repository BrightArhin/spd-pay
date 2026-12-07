<!-- Trans Type Field -->
<div class="form-group col-sm-6">
    {!! Form::label('trans_type', 'Trans Type:') !!}
    <select name="trans_type" id="trans_type" class="form-control" required >
        <option value="">Select</option>
        <option value="INITIAL DEPOSIT">Initial Deposit</option>
        <option value="INTEREST">Interest</option>
        <option value="FUNDS_TRANSFER">Funds Transfer</option>
        <option value="CHARGES">Charges</option>
        <option value="RECEIPTS">Receipts</option>
        <option value="TRANSFER_DEBIT">Payment</option>
    </select>
</div>

<!-- Bank Account Id Field -->
<div class="form-group col-sm-6">
    {!! Form::label('bank', 'Bank:') !!}
    {!! Form::select('bank', $banks, '', ['class' => 'form-control', 'placeholder'=>'Select', "id"=>"bank",'required']) !!}
</div>

<div class="form-group col-sm-6" id="bank_branch">
    {!! Form::label('branch', 'Bank Branch:') !!}
    <select name="branch" id="branch" class="form-control" required></select>
</div>
<!--<div style="display:none" id="fund_transfer">
    <div class="form-group col-sm-6">
        {!! Form::label('s_branch', 'Call  Branch:') !!}
        <select name="s_branch" id="s_branch" class="form-control" ></select>
    </div>

    <div class="form-group col-sm-6">
        {!! Form::label('s_bank_account', 'Call Account :') !!}
        <select name="s_bank_account" id="s_bank_account" class="form-control" ></select>
    </div>

    <div class="form-group col-sm-6">
        {!! Form::label('d_branch', 'Current Branch:') !!}
        <select name="d_branch" id="d_branch" class="form-control" ></select>
    </div>

    <div class="form-group col-sm-6">
        {!! Form::label('d_bank_account', 'Current Account :') !!}
        <select name="d_bank_account" id="d_bank_account" class="form-control" ></select>
    </div>
</div>-->

<div class="form-group col-sm-6" id="account">

    {!! Form::label('bank_account', 'Bank Account :') !!}
    <select name="bank_account" id="bank_account" class="form-control" required></select>
</div>






<!-- Amount Field -->
<div class="form-group col-sm-6">
    {!! Form::label('amount', 'Amount:') !!}
    {!! Form::number('amount', null, ['class' => 'form-control', 'placeholder'=>"0.00", 'required', 'name'=>'amount', 'min'=>'0', "step"=>"0.01", "pattern"=>"^\d+(?:\.\d{1,2})?$"]) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('remark', 'Remark:') !!}
    {!! Form::textArea('remark', null, ['class' => 'form-control','required','rows'=>5, 'placeholder'=>'Enter a remark' ]) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.accountBalances.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')

    <script>
        $(document).ready(function(){
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            let bank_id = ""
            let branch = ""
            let branch_id = ""

           $('#trans_type').change(function () {
               let trans_type = $('#trans_type').val()
               $('#account_b_create').trigger('reset')
               $('#trans_type').val(trans_type)
               $('#branch').html('')
               $('#bank_account').html('')
               // $('#s_branch').html('')
               // $('#s_bank_account').html('')
               // $('#d_branch').html('')
               $('#d_bank_account').html('')

               if(trans_type === 'FUNDS_TRANSFER'){
                   // $('#fund_transfer').show()
                   // $('#bank_branch').hide()
                   // $('#account').hide()


                   $('#bank').change(function () {
                       // $('#account_b_create').trigger('reset')
                       // $('#trans_type').val(trans_type)
                       // $('#bank').val($('#bank').val())
                       // $('#s_branch').html('')
                       // $('#d_branch').html('')
                       bank_id = $('#bank').val()
                       $.ajax({
                           type: "POST",
                           url: '/admin/getBankBranches',
                           data: {bank_id},
                           success: (response) => {
                               if (response.hasOwnProperty('success')) {
                                   // $('#s_branch').html('')
                                   // $('#d_branch').html('')

                                   // $('#s_branch').append($('<option>', {
                                   //     value: "",
                                   //     text: "Select"
                                   // }))
                                   //
                                   // $('#d_branch').append($('<option>', {
                                   //     value: "",
                                   //     text: "Select"
                                   // }))

                                   // const {branches} = response.success
                                   // branches.forEach(branch => {
                                   //     if(branch.name.toLowerCase().includes('CALL'.toLowerCase())){
                                   //         $('#s_branch').append($('<option>', {
                                   //             value: branch.id,
                                   //             text: branch.name
                                   //         }))
                                   //     }else {
                                   //         $('#d_branch').append($('<option>', {
                                   //             value: branch.id,
                                   //             text: branch.name
                                   //         }))
                                   //     }
                                   // })
                               }

                           }
                       })
                   })

                   // $('#s_branch').change(() => {
                   //     $('#s_bank_account').html('')
                   //
                   //     branch = $('#s_branch option:selected').text()
                   //     branch_id = $('#s_branch').val()
                   //
                   //     $.ajax({
                   //         type: "POST",
                   //         url: '/admin/getBankAccounts',
                   //         data: {branch_id},
                   //         success: (response) => {
                   //             if (response.hasOwnProperty('success')) {
                   //                 $('#s_bank_account').html('')
                   //                 $('#s_bank_account').append($('<option>', {
                   //                     value: "",
                   //                     text: "Select"
                   //                 }))
                   //
                   //                 const {bank_accounts} = response.success
                   //                 bank_accounts.forEach(account => {
                   //                     $('#s_bank_account').append($('<option>', {
                   //                         value: account.id,
                   //                         text: account.account_number
                   //                     }))
                   //                 })
                   //             }
                   //
                   //         }
                   //     })
                   // })

                   // $('#d_branch').change(() => {
                   //     $('#d_bank_account').html('')
                   //
                   //     branch = $('#d_branch option:selected').text()
                   //     branch_id = $('#d_branch').val()
                   //
                   //     $.ajax({
                   //         type: "POST",
                   //         url: '/admin/getBankAccounts',
                   //         data: {branch_id},
                   //         success: (response) => {
                   //             if (response.hasOwnProperty('success')) {
                   //                 $('#d_bank_account').html('')
                   //                 $('#d_bank_account').append($('<option>', {
                   //                     value: "",
                   //                     text: "Select"
                   //                 }))
                   //
                   //                 const {bank_accounts} = response.success
                   //                 bank_accounts.forEach(account => {
                   //                     $('#d_bank_account').append($('<option>', {
                   //                         value: account.id,
                   //                         text: account.account_number
                   //                     }))
                   //                 })
                   //             }
                   //
                   //         }
                   //     })
                   // })


               }else{
                   $('#s_branch').html('')
                   $('#s_bank_account').html('')
                   $('#d_branch').html('')
                   $('#d_bank_account').html('')
                   // $('#fund_transfer').hide()
                   $('#bank_branch').show()
                   $('#account').show()
               }

               // else{
               //     $('#bank').change(function () {
               //
               //
               //         $('#branch').html('')
               //
               //         bank_id = $('#bank').val()
               //         $.ajax({
               //             type: "POST",
               //             url: '/admin/getBankBranches',
               //             data: {bank_id},
               //             success: (response) => {
               //                 if (response.hasOwnProperty('success')) {
               //
               //                     $('#branch').append($('<option>', {
               //                         value: "",
               //                         text: "Select"
               //                     }))
               //
               //                     const {branches} = response.success
               //                     branches.forEach(branch => {
               //
               //                         $('#branch').append($('<option>', {
               //                             value: branch.id,
               //                             text: branch.name
               //                         }))
               //
               //                     })
               //                 }
               //
               //             }
               //         })
               //     })
               //     $('#branch').change(() => {
               //         $('#bank_account').html('')
               //         $('#reference').html('')
               //         branch = $('#branch option:selected').text()
               //         branch_id = $('#branch').val()
               //
               //         $.ajax({
               //             type: "POST",
               //             url: '/admin/getBankAccounts',
               //             data: {branch_id},
               //             success: (response) => {
               //                 if (response.hasOwnProperty('success')) {
               //
               //                     $('#bank_account').append($('<option>', {
               //                         value: "",
               //                         text: "Select"
               //                     }))
               //
               //                     const {bank_accounts} = response.success
               //                     bank_accounts.forEach(account => {
               //                         $('#bank_account').append($('<option>', {
               //                             value: account.id,
               //                             text: account.account_number
               //                         }))
               //                     })
               //                 }
               //
               //             }
               //         })
               //     })
               // }
           })




            $('#bank').change(function () {


                $('#branch').html('')
                bank_id = $('#bank').val()
                $.ajax({
                    type: "POST",
                    url: '/admin/getBankBranches',
                    data: {bank_id},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#branch').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))

                            const {branches} = response.success
                           // branches.forEach(branch => {
                               // $('#branch').append($('<option>', {
                                 //   value: branch.id,
                               //     text: branch.name
                             //   }))
                           // })
                         branches.forEach(branch => {
                                if(!branch.name.toLowerCase().includes('CALL'.toLowerCase())){
                                    $('#branch').append($('<option>', {
                                        value: branch.id,
                                        text: branch.name
                                    }))
                                }

                            })
                        }

                    }
                })
            })

            $('#branch').change(() => {
                $('#bank_account').html('')
                $('#reference').html('')
                branch = $('#branch option:selected').text()
                branch_id = $('#branch').val()

                $.ajax({
                    type: "POST",
                    url: '/admin/getBankAccounts',
                    data: {branch_id, bank_id: $('#bank').val()},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#bank_account').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))

                            const {bank_accounts} = response.success
                            bank_accounts.forEach(account => {
                                $('#bank_account').append($('<option>', {
                                    value: account.id,
                                    text: account.account_number
                                }))
                            })
                        }

                    }
                })
            })
        })
    </script>


@endpush
