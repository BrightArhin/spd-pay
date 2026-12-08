@extends('layouts.app')


@section('content')
    <div class="alert alert-warning alert-dismissible fade show" role="alert" id="the_alert" style="display: none">
        <p id="alert_body"></p>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <p style="display: none" id="advice_id">{{$advice_id}}</p>

    <div class="spd-page advice-report spd-advice">
        <header class="spd-page__head">
            <div class="spd-page__titles"><h1>Generate bank advice</h1></div>
            <button id="generate_button" type="submit" form="advice_form" class="btn btn-primary spd-page__action" disabled>
                <i class="material-icons" aria-hidden="true">description</i>
                <span>Generate advice</span>
            </button>
        </header>

        <section class="spd-advice-bar" aria-label="Advice criteria">
            {!! Form::open(['method' => 'POST', 'route' => 'admin.bank.getBankAdvice', 'class' => 'spd-qbar', 'id' => 'advice_form', 'data-loader' => 'button']) !!}
            @include('layouts.date_range', ['fromId' => 'from', 'toId' => 'to', 'label' => 'Cheque dates', 'placeholder' => 'Cheque dates'])
            <label class="spd-qbar__group" title="Bank">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">account_balance</i>
                {!! Form::select('bank', $banks, '', ['placeholder' => 'Bank', 'id' => 'bank', 'aria-label' => 'Bank']) !!}
            </label>
            <label class="spd-qbar__group" title="Branch">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">location_on</i>
                <select name="bank_branch" id="bank_branch" aria-label="Branch"><option value="">Branch</option></select>
            </label>
            <label class="spd-qbar__group spd-qbar__fixed" title="Account (bank code)">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">credit_card</i>
                <select name="bank_account_id" id="bank_code" aria-label="Account"><option value="">Account</option></select>
            </label>
            <label class="spd-qbar__group" title="Reference">
                <i class="material-icons spd-qbar__icon" aria-hidden="true">tag</i>
                <select name="ref_id" id="reference" aria-label="Reference"><option value="">Ref.</option></select>
            </label>
            <div class="spd-seg" role="radiogroup" aria-label="Payment mode">
                <label><input type="radio" name="is_online" value="NO" checked><span>Cheque</span></label>
                <label><input type="radio" name="is_online" value="YES"><span>Online</span></label>
            </div>
            {!! Form::close() !!}
        </section>
        <p id="errors" class="errors spd-advice-error" role="alert"></p>

        <div class="spd-advice-empty" id="advice_empty">
            <i class="material-icons" aria-hidden="true">article</i>
            <strong>Your advice letter will appear here</strong>
            <span>Pick the cheque dates, bank account and reference above, then select Generate advice.</span>
        </div>

        <section class="spd-advice-preview">
            <div class="buttons spd-advice-actions" style="display: none">
                <div>
                    <h2>Advice preview</h2>
                    <p><span id="advice_summary"></span> &middot; Check the letter, then submit it for the Chief Cashier's signature.</p>
                </div>
                <button class="btn btn-primary hide_button" id="ok" data-loader-text="Submitting for approval…">
                    <i class="material-icons" aria-hidden="true">send</i> Submit for approval
                </button>
            </div>

            <div class="report-content spd-letter">
                @include('admin.dashboard.partials.advice_letterhead')

                <div class="spd-letter__address">
                    <span>THE BANK MANAGER</span>
                    <span id="the_bank"></span>
                    <span id="the_branch"></span>
                </div>

                <p class="spd-letter__intro">
                    WE ADVISE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR<br>
                    ACCOUNT NO. <span id="the_account"></span> TO THE PAYEES LISTED BELOW
                </p>

                <table class="spd-letter__table">
                    <thead>
                    <tr>
                        <th>DATE</th>
                        <th>PAYEES</th>
                        <th>CHEQUE No.</th>
                        <th>AMOUNT</th>
                    </tr>
                    </thead>
                    <tbody id="advice_data"></tbody>
                </table>

                <div class="spd-letter__sign">
                    <div class="finance">
                        <span class="spd-letter__sign-title">CERTIFIED BY</span>
                        <span class="spd-letter__sign-line"></span>
                        <span id="dd_role">{!! \App\Support\AdviceSettings::financeTitleHtml() !!}</span>
                    </div>
                    <div class="cashier">
                        <span class="spd-letter__sign-title">PREPARED BY</span>
                        <span id="cc_sig"></span>
                        <span id="cc_name"></span>
                        <span id="cc_role"></span>
                    </div>
                </div>
            </div>
        </section>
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
                $('#generate_button').prop('disabled', !$(this).val())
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
                $('#generate_button').prop('disabled', true)
                branch = $('#bank_branch option:selected').text()
                branch_id = $('#bank_branch').val()

                $.ajax({
                    type: "POST",
                    url: '/admin/getBankAccounts',
                    data: {branch_id, bank_id: $('#bank').val()},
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
                $('#bank_code').html('')
                $('#reference').html('')
                $('#generate_button').prop('disabled', true)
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
                if (!the_reference) {
                    alertify.alert('Not ready yet', 'The advice reference number has not loaded. Check that a reference format and financial year are set up, then select Generate advice again.');
                    return
                }
                const ref_id = the_reference.id
                const ad_ref = $('#refcode').text()
                const advice_date = $('#advice_date').text()
                const is_online = $('input[name="is_online"]:checked').val()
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

                            alertify.alert('Not saved', $('<div>').text(response.error || 'The advice could not be saved.').html());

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
                const is_online = $('input[name="is_online"]:checked').val()

                from = $('#from').val()
                to = $('#to').val() || from
                if (!from) {
                    $("#errors").text("Choose the cheque dates to include.");
                    $('#errors').show()
                    $('.spd-range__input').trigger('click')
                } else if (Date.parse(from) > Date.parse(to)) {

                    $("#errors").text("The EndDate cannot be less than the StartDate");
                    $('#errors').show()

                } else {
                    let markup = "";
                    let refcode ;
                    the_reference = null
                    console.log(is_online)

                    $.ajax({
                        type: "POST",
                        url: '/admin/getReferenceCode',
                        data: {branch_id, reference, bank_id: bank},
                        success: (response)=>{
                          const {advice_reference,reference} = response.success
                            refcode = advice_reference
                            the_reference = reference
                            $('#refcode').text(refcode)
                        },
                        error: (xhr)=>{
                            const msg = xhr.responseJSON && xhr.responseJSON.error
                            if (msg) { $('#errors').text(msg).show() }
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
                                const total = advice.reduce((sum, row) => sum + parseFloat(row.amount || 0), 0)
                                $('#advice_summary').text(advice.length + (advice.length === 1 ? ' cheque' : ' cheques') + ', ' +
                                    new Intl.NumberFormat('en-GH', {style: 'currency', currency: 'GHS'}).format(total))
                                $('#advice_empty').hide()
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
                                $('#advice_empty').show()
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

