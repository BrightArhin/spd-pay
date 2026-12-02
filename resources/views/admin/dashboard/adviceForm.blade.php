@extends('layouts.app')


@section('content')
    <div class="alert alert-warning alert-dismissible fade show" role="alert" id="the_alert" style="display: none">
        <p id="alert_body"></p>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <p style="display: none" id="advice_id">{{$advice_id}}</p>
    <div class="advice-report">
        <div class="container bank-form ">
            {!! Form::open(['method'=>'POST', 'route'=>'admin.bank.getBankAdvice', 'class'=>'form-inline' ,'id'=>'advice_form']) !!}
            <div style="padding: 20px 20px;margin: 0 auto; border: 1px solid lightgray; border-radius: 10px">
                <table style="">
                    <tbody >
                    <tr>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">From</div>
                                </div>
                                {!! Form::date('from', null, ['class' => 'form-control','id'=>'from']) !!}
                            </div>

                        </td>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">To</div>
                                </div>
                                {!! Form::date('to', null, ['class' => 'form-control','id'=>'to']) !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="bank_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Bank</div>
                                </div>
                                {!! Form::select('bank', $banks, '', ['class' => 'form-control', 'placeholder'=>'Select', "id"=>"bank"]) !!}
                            </div>
                        </td>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_code_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Branch</div>
                                </div>
                                <select name="bank_branch" id="bank_branch" class="form-control"></select>
                            </div>

                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_code_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Bank Code</div>
                                </div>
                                <select name="bank_account_id" id="bank_code" class="form-control"></select>
                            </div>
                        </td>

                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_code_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Payment Mode</div>
                                </div>
                                <select name="is_online" id="is_online" class="form-control" required>
                                    <option value="NO">Cheque</option>
                                    <option value="YES">Online</option>
                                </select>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_code_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Ref.</div>
                                </div>
                                <select name="ref_id" id="reference" class="form-control"></select>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <button id="generate_button" type="submit" class="btn mb-2" style="margin-left:156px; display:none; background-color: #3c2415; color: white">GENERATE BANK
                                ADVICE
                            </button>
                        </td>
                        <td></td>
                    </tr>
                    </tbody>
                </table>
            </div>


            {!! Form::close() !!}
        </div>
        <p id="errors" class="errors"></p>
        <div>
            <div class="report-content">
                <div style="margin-left: 20px">
                    <table>
                        <tr>
                            <td>
                                <div class="logo-content">
                                    <img class="the_logo" src="{{asset('img/spd.png')}}" alt="">
                                    <p class="reply-text ">IN YOUR REPLY</p>
                                    <p class="reply-text reply-text-extended ">PLEASE QUOTE: <span style="color: black;font-family: Arial,sans-serif" id="refcode"></span></p>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column">
                                    <h3 style='margin-top:-70px;'   class="leter-heading">SEED PRODUCTION DIVISION </h3>
                                    <p  style='font-size:24px;font-weight:bold'  class="align-middle u-margin-bottom">(COCOBOD)</p>
                                    
                                </div>
                            </td>
                            <td>
                                <div style="transform: translateY(-14px);"  class="contact-block">
                                    <p class="u-margin-bot">P.O.Box 3197</p>
                                    <p class="u-margin-bot">Accra - Ghana</p>
                                    <p class="u-margin-bot">Tel:233-302-661236</p>
                                    <p class="u-margin-bot">Fax:233-32-668698</p>
                                    <p class="u-margin-bot">Email: info.spd@cocobod.gh</p>
                                   
                                    <p style="transform: translateY(47px)"  class="u-margin-top">DATE <span id="advice_date" style="color: black; font-family: Arial,sans-serif">{{Illuminate\Support\Carbon::now()->isoFormat('DD-MMMM-YYYY')}}</span></p>
                                </div>
                            </td>
                        </tr>
                    </table>

                </div>


                <div class="row">
                    <div class="col-sm-6 salutation_block the_manager">
                        <span>THE BANK MANAGER</span><br>
                        <span id="the_bank"></span><br>
                        <span id="the_branch"></span><br>
                    </div>
                </div>
                <br>

                <div class="row">
                    <div class="col-sm-6 salutation_block">
                        <span>WE ADVICE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR</span><br>
                        <span>ACCOUNT N0.  <span id="the_account"></span>   TO THE PAYEES LISTED BELOW</span>
                    </div>
                </div>

                <div class="advice-table">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>DATE</th>
                            <th>PAYEES</th>
                            <th>CHEQUE No.</th>
                            <th>AMOUNT</th>
                        </tr>
                        </thead>
                        <tbody id="advice_data">

                        </tbody>
                    </table>
                </div>
                <div class="row test">
                    <div class="col-sm-6" style="font-weight: bold">
                        <div class="finance">
                            <span>CERTIFIED BY</span><br><br>
                            <span>...................</span><br>
                            <span></span>
                        </div>
                    </div>
                    <div class="col-sm-6" style="text-align: left;  font-weight: bold">
                        <div class="cashier">
                            <span>PREPARED BY</span><br><br>
                            <span id="cc_sig"></span><br>
                            <span id="cc_name"></span>
                            <span id="cc_role"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="buttons">
                <div class="row">
                    <div class="col-sm-1">
                        <button class="btn hide_button" style="background-color: limegreen; color: white;" id="ok">
                            Submit
                        </button>
                    </div>

                </div>
            </div>

        </div>


    </div>

    <div class="toast" id="successToast" style="position: absolute; top: 80px; right: 10px;">
        <div class="toast-header">
            <strong class="mr-auto"><i class="fa fa-grav"></i> Alert!</strong>
            <small>11 mins ago</small>
            <button type="button" class="ml-2 mb-1 close" data-dismiss="toast">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="toast-body">
            <div id="success_message"></div>
        </div>
    </div>

@endsection


@push('scripts')
    <script>

        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })
            const advice_id = $('#advice_id').text()
            $.ajax({
                type: 'POST',
                data: {advice_id},
                url: '/checkCCSign',
                context: document.body,
                success: (response) => {
                    console.log(response)
                    if (response.cc_signed == 1) {

                        $('#cc_sig').html(response.signature)
                        $('#cc_name').html(response.name)
                        $('#cc_role').html(response.role)

                    }
                }
            })

            $('#reference').change(function(){
                $('#generate_button').show()
            })

            let signature = ""
            let name = ""
            let role = ""
            let branch = ""
            let branch_id = ""
            let bank_code = ""
            let bank_account_id = ""
            let advicePayees;
            let bank_id = ""
            let from = ""
            let to = ""
            let the_reference;
            $('#bank_branch').change(() => {
                $('#bank_code').html('')
                $('#reference').html('')
                branch = $('#bank_branch option:selected').text()
                branch_id = $('#bank_branch').val()

                $.ajax({
                    type: "POST",
                    url: '/admin/getBankAccounts',
                    data: {branch_id},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#bank_code').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))

                            $('#reference').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))
                            const {bank_accounts, references} = response.success
                            references.forEach(reference => {
                                $('#reference').append($('<option>', {
                                    value: reference.id,
                                    text: reference.code
                                }))
                            })

                            bank_accounts.forEach(account => {
                                $('#bank_code').append($('<option>', {
                                    value: account.id,
                                    text: account.account_number
                                }))
                            })
                        }

                    }
                })
            })


            $('#bank_code').change(() => {
                bank_code = $('#bank_code option:selected').text()
                bank_account_id = $('#bank_code').val()
            })


            $('#bank').change(function () {


                $('#bank_branch').html('')
                bank_id = $('#bank').val()
                $.ajax({
                    type: "POST",
                    url: '/admin/getBankBranches',
                    data: {bank_id},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#bank_branch').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))
                            const {branches} = response.success
                           // branches.forEach(branch => {
                              //  $('#bank_branch').append($('<option>', {
                                 //   value: branch.id,
                               //     text: branch.name
                             //   }))
                           // })
                          branches.forEach(branch => {
                                if(!branch.name.toLowerCase().includes('CALL'.toLowerCase())){
                                    $('#bank_branch').append($('<option>', {
                                        value: branch.id,
                                        text: branch.name
                                    }))
                                }

                            })
                        }

                    }
                })
            })

            $('#ok').click(function () {
                const ref_id = the_reference.id
                const ad_ref = $('#refcode').text()
                const advice_date = $('#advice_date').text()
                const is_online = $('#is_online').val()
                $.ajax({
                    type: "POST",
                    url: '/admin/okForCheques',
                    data: { bank_account_id, branch_id, bank_id, from, to, ref_id,ad_ref,advice_date,advicePayees, is_online},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            alertify.alert('Advice Ready for Approval').set({
                                onshow: null,
                                onclose: function () {
                                    $('#ok').hide();
                                }
                            });


                        } else {
                            console.log(response.error)

                            alertify.alert('Error Saving Advice For Approval');

                        }
                    }
                })
            })



            $('#advice_form').submit(function (event) {
                event.preventDefault()

                $('#advice_data').html("")
                $('.report-content').hide()
                $('.buttons').hide()
                $('#errors').hide()
                const bank = $('#bank').val()
                const bank_account_id = $('#bank_code').val()
                const branch_id = $('#bank_branch').val()
                const reference = $('#reference option:selected').text()
                const is_online = $('#is_online').val()

                from = $('#from').val()
                to = $('#to').val()
                if (Date.parse(from) > Date.parse(to)) {

                    $("#errors").text("The EndDate cannot be less than the StartDate");
                    $('#errors').show()

                } else {
                    let markup = "";
                    let refcode ;
                    console.log(is_online)

                    $.ajax({
                        type: "POST",
                        url: '/admin/getReferenceCode',
                        data: {branch_id,reference},
                        success: (response)=>{
                          const {advice_reference,reference} = response.success
                            refcode = advice_reference
                            the_reference = reference
                            $('#refcode').text(refcode)
                        }
                    })
                    $.ajax({
                        type: "POST",
                        url: '/admin/getBankAdvice',
                        data: {from, to, bank_account_id, bank, branch,is_online},
                        success: (response) => {

                            if (response.hasOwnProperty('success')) {

                                const {advice} = response.success
                                advicePayees = advice
                                $('#the_bank').text(advice[0].bank_name.toUpperCase())
                                $('#the_branch').text(branch.toUpperCase())
                                $('#the_account').text(bank_code)

                                markup = "";
                                advice.forEach(advice => {
                                    markup += `
                                <tr>
                                    <td>${moment(advice.date).format('DD-MMMM-YYYY')}</td>
                                    <td>${advice.payee_name.toUpperCase()}</td>
                                    <td>${advice.cheque_no}</td>
                                    <td>${new Intl.NumberFormat('en-GH', {
                                        style: 'currency',
                                        currency: 'GHS'
                                    }).format(advice.amount)}</td>
                                </tr>`
                                })
                                $('#advice_data').append(markup)
                                $('.report-content').show()

                                $('.buttons').show()

                                const result = advicePayees.some((the_advice) => {
                                    return the_advice.status === 'READY_FOR_ADVICE'
                                })

                                if (result) {
                                    $('#sms').hide()
                                    $('#ok').show()
                                    $('#download').show()
                                } else {
                                    $('#sms').show()
                                    $('#ok').hide()
                                    $('#download').show()
                                }
                            } else {
                                console.log(response.error)
                                $('#errors').text(response.error)
                                $('#errors').show()
                            }
                        }
                    })
                }


            })


            $('.advice-report').find('#print').on('click', function () {
                $.print(".report-content");
            });


            $('#download').click(function () {
                let date = $('input[name="date"]').val()
                html2canvas($('.report-content'), {
                    onrendered: function (canvas) {
                        var data = canvas.toDataURL();
                        var docDefinition = {
                            content: [{
                                image: data,
                                width: 500,
                                style: 'all'
                            }],

                            styles: {
                                all: {
                                    fontSize: 22,
                                    bold: true
                                }
                            }

                        };
                        pdfMake.createPdf(docDefinition).download("Bank_Advice_for_" + date + ".pdf");
                    }
                });
            });

            $('#sms').click(function () {
                $("#message_template").val("Dear[payee],\nYour cheque of an amount of [amount] is ready.Cheque No. [cheque_no].\n" +
                    "Trans. reference  [transcode] \n" +
                    "Proceed to SPD cash office with your receipt");
                $(".sms-template").show()
            })

            $('#temp_pay_name').click(function (event) {
                event.preventDefault()
                let text_so_far = $('#message_template').val()
                text_so_far += "[payee]";
                $('#message_template').val(text_so_far)

            })

            $('#temp_trans_code').click(function (event) {
                event.preventDefault()
                let text_so_far = $('#message_template').val()
                text_so_far += "[transcode]";
                $('#message_template').val(text_so_far)

            })

            $('#temp_phone_num').click(function (event) {
                event.preventDefault()
                let text_so_far = $('#message_template').val()
                text_so_far += "[phone_number]";
                $('#message_template').val(text_so_far)

            })

            $('#temp_amount').click(function (event) {
                event.preventDefault()
                let text_so_far = $('#message_template').val()
                text_so_far += "[amount]";
                $('#message_template').val(text_so_far)

            })

            $('#temp_cheque_no').click(function (event) {
                event.preventDefault()
                let text_so_far = $('#message_template').val()
                text_so_far += "[cheque_no]";
                $('#message_template').val(text_so_far)

            })


            $('#sms-form').submit(function (event) {
                event.preventDefault()
                $('#the_alert').hide()
                const message = $('#message_template').val()
                $.ajax({
                    type: "POST",
                    url: '/admin/sendSMS',
                    data: {advicePayees, message},
                    success: (response) => {
                        if (response.hasOwnProperty('success')) {

                            $('#alert_body').text(response.success)
                            $('#the_alert').show();

                        } else {
                            console.log(response.error)
                            $('#alert_body').text(response.error)
                            $('#the_alert').show()
                        }

                    }
                })


            })

        })


        $(document).on({
            ajaxStart: function () {
                $("body").addClass("loading");
                $('#sending_btn').html('<div class="spinner-border text-primary" role="status">\n' +
                    '  <span class="sr-only">Loading...</span>\n' +
                    '</div>')
            },
            ajaxStop: function () {
                $("body").removeClass("loading");
                $('#sending_btn').html("Send")
            }
        });
    </script>
@endpush

