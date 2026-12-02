@extends('layouts.app')

{{--,'id'=>'report_form'--}}
@section('content')
    <div class="advice-report">
        <div class="container bank-form ">
            {!! Form::open(['method'=>'POST', 'class'=>'form-inline','id'=>'receipt_form' ]) !!}
            <div style="padding: 20px 20px;margin: 0 auto; border: 1px solid lightgray; border-radius: 10px">
            <table>
                <tbody>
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
                            <select name="bank" id="bank" class="form-control">
                                <option class="form-control" value="">Please Select</option>
                                <option class="form-control" value="all">All</option>

                                @foreach($banks as $id => $name)

                                    <option value="{{$id}}" name="">{{$name}}</option>

                                @endforeach
                            </select>
                        </div>
                    </td>
                    <td>
                        <div class="input-group mb-2 mr-sm-2" id="Branch">
                            <div class="input-group-prepend">
                                <div class="input-group-text">Branch</div>
                            </div>
                            <select name="bank_branch" id="bank_branch" class="form-control"></select>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="input-group mb-2 mr-sm-2" id="account_number_field">
                            <div class="input-group-prepend">
                                <div class="input-group-text">Account Number</div>
                            </div>
                            <select name="bank_account_id" id="bank_code" class="form-control"></select>
                        </div>
                    </td>
                    <td>
                        <div class="input-group mb-2 mr-sm-2" id="account_type_id_field">
                            <div class="input-group-prepend">
                                <div class="input-group-text">Account Type</div>
                            </div>
                            {!! Form::text('account_code_id', null, ['class' => 'form-control', 'value'=>"", 'id'=>'account_code_id']) !!}
                        </div>

                    </td>

                </tr>
                <tr>
                    <td colspan="2">
                        <button type="submit" class="btn mb-2" style="background-color: #eaad00; color: white; margin-left: 174px">GENERATE REPORT</button>
                    </td>
                    <td></td>
                </tr>
                </tbody>
            </table>
            </div>
            <div style="width:57%; margin:0 auto">
                <ul id="search_result">

                </ul>
            </div>


            {!! Form::close() !!}
        </div>
        <p id="errors" class="errors"></p>
        <div class="container">

            <div class="report-content content">
                <div class="row">
                    <div class="col-sm-2">
                        <div class="logo-box">
                            <img src="{{asset('img/cocobod-logo.png')}}" class="report-logo" alt="">
                        </div>
                    </div>

                    <div class="col-sm-10">
                        <p class="leter-heading u-margin-bottom-2">GHANA COCOA BOARD</p>

                        <h5 class="move">Transaction Summary for the period of <span id="from_date"
                                                                                     style="font-weight: bold"></span>
                            to <span id="to_date" style="font-weight: bold"></span>
                            <br> <span id="bank_name" style="font-weight: bold"></span> Accounts</h5>
                    </div>
                </div>


                <div class="row">

                    <div class="container advice-table table-responsive">
                        <table class="table table-bordered" id="summaryTable">
                            <thead id="d_header">
                            </thead>
                            <tbody id="advice_data">

                            </tbody>
                        </table>
                    </div>


                </div>

            </div>

            <div class="buttons">
                <button class="btn" style="display:none ;background-color: #5c3313;color: white" id="download">Download</button>
                <button class="btn" style="display:none ;background-color: limegreen;color: white" id="excel">Export to Excel</button>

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

                    $('#account_code_id').keyup(function () {
                        const searchTerm = $('#account_code_id').val()

                        $.ajax({
                            type: "POST",
                            url: '/findCode',
                            data: {searchTerm},
                            success: (response) => {
                                if (response.hasOwnProperty('code')) {
                                    $('#search_result').html("")
                                    const {code} = response
                                    if (code.length !== 0) {
                                        let markup_1 = ""

                                        code.forEach(code => {

                                            markup_1 += `<li  id=${code.id}  class="payee-list-item">${code.name}</li>`

                                        })
                                        $('#search_result').removeClass("small_results")
                                        $('#search_result').addClass("search_result")
                                        $('#search_result').append(markup_1)
                                        $('#search_result').show()

                                    } else {
                                        $('#search_result').html("")
                                        $('#search_result').removeClass("search_result")
                                        $('#search_result').addClass('small_results')
                                        $('#search_result').append(`<li id=${code.id} class="payee-list-item">${code.name}</li>`)
                                    }

                                } else if (response.error === "No record found for the search string") {

                                    $('#cheque_no_field').hide()
                                    $('#bank_field').hide()
                                    $("#amount_field").hide()
                                    $("#branch_field").hide()
                                    $('#bank_account_field').hide()
                                    $('#remark_field').hide()
                                    $('#btns_field').hide()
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


                    $('#account_code_id').keyup(function (event) {
                        if (event.keyCode === 8 || event.keyCode === 46) {
                            const searchTerm = $('#account_code_id').val()
                            $.ajax({
                                type: "POST",
                                url: '/findCode',
                                data: {searchTerm},
                                success: (response) => {
                                    if (response.hasOwnProperty('code')) {
                                        $('#search_result').html("")

                                        $("#amount_field").show()
                                        $("#cheque_no_field").show()
                                        $("#account_type_field").show()
                                        $("#remark_field").show()
                                        $("#bank_field").show()
                                        $("#branch_field").show()
                                        $('#btns_field').show()
                                        $('#bank_account_field').show()
                                        const {code} = response
                                        if (code.length !== 0) {
                                            let markup_1 = ""

                                            code.forEach(code => {
                                                markup_1 += `<li id=${code.id} class="payee-list-item">${code.name}</li>`
                                            })
                                            $('#search_result').removeClass("small_results")
                                            $('#search_result').addClass("search_result")
                                            $('#search_result').append(markup_1)
                                            $('#search_result').show()
                                        } else {
                                            $('#search_result').removeClass("search_result")
                                            $('#search_result').addClass("small_results")
                                            $('#search_result').html("")
                                            $('#search_result').append(`<li id=${code.id} class="payee-list-item" >${code.name}</li>`)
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

                    $('#search_result').on("click", ".payee-list-item", function () {
                        $('#account_code_id').val($(this).text())
                        $('#account_code_id').attr('value', $(this).attr('id'))
                        $('#search_result').html("")
                        $('#search_result').hide()

                    })

                    let bank_code = ""
                    let branch;
                    let branch_id;
                    let bank_id;

                    // $("#excel").click(function (e) {
                    //     window.open('data:application/vnd.ms-excel,' + encodeURIComponent($('.advice-table').html()));
                    //     e.preventDefault();
                    // });
                    $("#excel").click(function(){
                        $('#summaryTable').tableExport({
                            formats:["xlsx"]
                        })
                    })

                    $('#bank_code').change(() => {
                        bank_code = $('#bank_code option:selected').text()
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


                    $('#bank_branch').change(() => {
                        $('#bank_code').html('')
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


                    let advicePayees;
                    $('#receipt_form').submit(function (event) {
                        event.preventDefault()

                        $('#advice_data').html("")
                        $('.report-content').hide()
                        $('#errors').hide()
                        const from = $("#from").val()
                        const to = $("#to").val()
                        const bank_id = $('#bank').val()
                        const bank_account_id = $('#bank_code').val()
                        const account_code_id = $('#account_code_id').attr('value')
                        if (Date.parse(from) > Date.parse(to)) {

                            $("#errors").text("The EndDate cannot be less than the StartDate");
                            $('#errors').show()

                        } else {
                            let markup = "";
                            let url


                            $.ajax({
                                type: "POST",
                                url: '/r_generic',
                                data: {bank_account_id, bank_id, from, to, account_code_id},
                                success: (response) => {
                                    if(response.hasOwnProperty('success')){
                                        console.log(response.success)
                                        const {sum, results, type} = response.success
                                        if (type == 'first') {
                                            $('#d_header').html('')
                                            if (from && to) {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY ON ${($('#bank option:selected').text()).toUpperCase()} ACCOUNTS`)
                                            }

                                            const html = `
                                         <tr>

                                          <th>DATE</th>
                                          <th>RECEIPT NUMBER</th>
                                          <th>BRANCH</th>
                                          <th>PAYEE</th>
                                          <th>ACCOUNT NAME</th>
                                          <th>ACCOUNT CODE</th>
                                          <th>NARRATION</th>
                                          <th>AMOUNT(GHS)</th>

                                        </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                            <tr>
                                                 <td>${transaction.receipt_date}</td>
                                                 <td>${transaction.receipt_number}</td>

                                                 <td>${transaction.branch.toUpperCase()}</td>
                                                 <td>${transaction.payee.toUpperCase()}</td>
                                                 <td>${transaction.account_name.toUpperCase()}</td>
                                                  <td>${transaction.account_code}</td>
                                                  <td>${transaction.narration.toUpperCase()}</td>
                                                 <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                                  </td>
                                            </tr>

                                        `
                                            })
                                            markup2 += `
                                    <tr>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style=" border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>

                                    `
                                            $('#d_header').append(html)
                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()
                                        } else if (type == 'second' || type == 'fourth') {
                                            $('#d_header').html('')
                                            if (from && to) {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY FOR ' + ($('#bank option:selected').text()).toUpperCase() + ' ON ACCOUNT NUMBER ' + $('#bank_code option:selected').text() + '' + ' \n BETWEEN ' + from + 'to ' + to

                                                $('.move').text(title)
                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY FOR ${($('#bank option:selected').text()).toUpperCase()} ON ACCOUNT NUMBER ${$('#bank_code option:selected').text()} ACCOUNTS`)
                                            }

                                            const html_2 = `
                                             <tr>
                                               <th>DATE</th>
                                               <th>RECEIPT_NUMBER</th>
                                               <th>PAYEE</th>
                                               <th>ACCOUNT NAME</th>
                                               <th>ACCOUNT CODE</th>
                                               <th>NARRATION</th>
                                               <th>AMOUNT(GHS)</th>
                                            </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>
                                              <td>${transaction.receipt_date}</td>
                                             <td>${transaction.receipt_number}</td>
                                             <td>${transaction.payee.toUpperCase()}</td>
                                             <td>${transaction.account_code.toUpperCase()}</td>
                                             <td>${transaction.account_name.toUpperCase()}</td>
                                             <td>${transaction.narration.toUpperCase()}</td>
                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>

                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>

                                      <td style=" border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>

                                    `
                                            $('#d_header').append(html_2)
                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()


                                        } else if (type == 'third') {
                                            $('#d_header').html('')
                                            if (from != "" && to != "") {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY FOR ACCOUNT TYPE ' + ($('#account_code_id').val()).toUpperCase() + ' \n BETWEEN ' + from + ' to ' + to

                                                $('.move').text(title)

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY FOR ACCOUNT TYPE: ${($('#account_code_id').val()).toUpperCase()}`)
                                            }


                                            let markup = "";
                                            let markup2 = "";
                                            const html_3 = `
                                             <tr>
                                              <th>DATE</th>
                                              <th>RECEIPT NUMBER</th>
                                              <th>PAYEE</th>
                                              <th>BANK</th>
                                               <th>ACCOUNT NUMBER</th>
                                              <th>NARRATION</th>
                                              <th>AMOUNT(GHS)</th>
                                            </tr>
                                            `
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>
                                            <td>${transaction.receipt_date}</td>
                                            <td>${transaction.receipt_number}</td>
                                            <td>${transaction.payee.toUpperCase()}</td>
                                            <td>${transaction.bank.toUpperCase()}</td>
                                             <td>${transaction.account_number}</td>
                                             <td>${transaction.narration.toUpperCase()}</td>

                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>

                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>
                                    `
                                            $('#d_header').append(html_3)

                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()

                                        }
                                        else if (type == 'n/a') {
                                            $('#d_header').html('')
                                            console.log(from)
                                            if (from != "" && to != "") {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY FOR ' + ($('#bank option:selected').text()).toUpperCase() + ' ON ACCOUNT TYPE : '+($('#account_type_id option:selected').text()).toUpperCase()+ ' \n BETWEEN ' + from + ' to ' + to

                                                $('.move').text(title)

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY FOR ${($('#bank option:selected').text()).toUpperCase()} ON ACCOUNT TYPE: ${($('#account_type_id option:selected').text()).toUpperCase()}`)
                                            }

                                            const html_4 = `
                                             <tr>
                                              <th>DATE</th>
                                              <th>RECEIPT NUMBER</th>
                                              <th>PAYEE</th>
                                              <th>DESCRIPTION</th>
                                              <th>PAYEE</th>
                                              <th>AMOUNT(GHS)</th>
                                            </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>
                                            <td>${transaction.bank.toUpperCase()}</td>
                                             <td>${transaction.at.toUpperCase()}</td>
                                             <td>${transaction.asub.toUpperCase()}</td>
                                             <td>${transaction.payee_name.toUpperCase()}</td>

                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>

                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>
                                    `
                                            $('#d_header').append(html_4)
                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()


                                        }

                                        else if (type == 'fifth') {
                                            $('#d_header').html("")
                                            if (from != "" && to != "") {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY FOR ' + ($('#bank option:selected').text()).toUpperCase() + ' ON ACCOUNT NUMBER '+ $('#bank_account_id option:selected').text()+ ' ON ACCOUNT TYPE : '+($('#account_type_id option:selected').text()).toUpperCase()+ ' \n BETWEEN ' + from + ' to ' + to

                                                $('.move').text(title)

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY FOR ${($('#bank option:selected').text()).toUpperCase()} ON ACCOUNT NUMBER:  ${$('#bank_account_id option:selected').text()}  ON ACCOUNT TYPE: ${($('#account_type_id option:selected').text()).toUpperCase()}`)
                                            }

                                            const html_5 = `
                                             <tr>
                                              <th>DATE</th>
                                              <th>RECEIPT NUMBER</th>
                                              <th>PAYEE</th>
                                              <th>NARRATION</th>
                                              <th>AMOUNT(GHS)</th>
                                            </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>

                                             <td>${transaction.receipt_date}</td>
                                             <td>${transaction.receipt_number}</td>

                                             <td>${transaction.payee.toUpperCase()}</td>
                                             <td>${transaction.narration.toUpperCase()}</td>
                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>

                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>
                                    `
                                            $('#d_header').append(html_5)
                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
					                        $('#excel').show()
                                        }
                                        else if (type == 'sixth') {
                                            $('#d_header').html('')
                                            if (from != "" && to != "") {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY BETWEEN ' + from + ' to ' + to

                                                $('.move').text(title)

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY `)
                                            }

                                            const html_6 = `
                                             <tr>

                                              <th>DATE</th>
                                              <th>RECEIPT NUMBER</th>
                                              <th>BANK</th>
                                              <th>BRANCH</th>
                                              <th>PAYEE</th>
                                              <th>ACCOUNT NAME</th>
                                              <th>ACCOUNT CODE</th>
                                              <th>NARRATION</th>
                                              <th>AMOUNT(GHS)</th>
                                            </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>
                                             <td>${transaction.receipt_date}</td>
                                              <td>${transaction.receipt_number}</td>
                                             <td>${transaction.bank.toUpperCase()}</td>
                                             <td>${transaction.branch.toUpperCase()}</td>
                                             <td>${transaction.account_name.toUpperCase()}</td>
                                             <td>${transaction.account_code}</td>
                                             <td>${transaction.narration.toUpperCase()}</td>

                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>

                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>
                                      <td style="border: none;"></td>

                                      <td style="border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH').format(sum)}
                                              </p></td>
                                    </tr>
                                    `
                                            $('#d_header').append(html_6)
                                            $('#advice_data').append(markup)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()
                                        }
                                        else if (type == 'all') {
                                            $('#d_header').html('')
                                            if (from != "" && to != "") {
                                                $('#from_date').text(moment(from).format('DD-MMMM-YYYY'))
                                                $('#to_date').text(moment(to).format('DD-MMMM-YYYY'))
                                                const title = 'TRANSACTION SUMMARY FOR ALL BANKS BETWEEN ' + from + ' to ' + to

                                                $('.move').text(title)

                                            } else {
                                                $('.move').text(`ALL TIME TRANSACTION SUMMARY FOR ALL BANKS`)
                                            }

                                            const html_all = `
                                             <tr>
                                              <th>BANK</th>
                                              <th>AMOUNT</th>
                                            </tr>
                                            `
                                            let markup = "";
                                            let markup2 = "";
                                            results.forEach(transaction => {
                                                markup += `
                                        <tr>
                                             <td>${transaction.bank.toUpperCase()}</td>
                                             <td>${new Intl.NumberFormat('en-GH').format(transaction.amount)}
                                              </td>
                                        </tr>
                                        `
                                            })
                                            markup2 += `
                                    <tr>
                                      <td style="border :none; font-weight: bold;text-align: right">Total:</td>
                                      <td style="border: none"><p class="total">${new Intl.NumberFormat('en-GH', {
                                                style: 'currency'
                                            }).format(sum)}
                                              </p></td>
                                    </tr>
                                    `
                                            $('#d_header').append(html_all)
                                            $('#advice_data').append(markup2)
                                            $('.report-content').show()
                                            $('#download').show()
                                            $('#excel').show()
                                        }
                                    }else{
                                        $('.report-content').hide()
                                        $('#errors').text(response.error)
                                        $('#errors').show()
                                    }

                                }
                            })
                        }

                    })

                    function getClippedRegion(image, x, y, width, height) {
                        var canvas = document.createElement("canvas"),
                            ctx = canvas.getContext("2d");

                        canvas.width = width;
                        canvas.height = height;
                        ctx.drawImage(image, x, y, width, height, 0, 0, width, height);

                        return {
                            image: canvas.toDataURL(),
                            width: 500
                        };
                    }

                    $(".download").click(function () {

                        html2canvas($(".report-content")[0], {
                            onrendered: function (canvas) {
                                let splitAt = 775;
                                let images = [];
                                let y = 0;
                                while (canvas.height > y) {
                                    images.push(getClippedRegion(canvas, 0, y, canvas.width, splitAt));
                                    y += splitAt;
                                }
                                var docDefinition = {
                                    content: images,
                                    pageSize: "LETTER"
                                };
                                pdfMake.createPdf(docDefinition).download(`Summary.pdf`)
                            }
                        });
                    });


                })

                $(document).on({
                    ajaxStart: function () {
                        // $("body").addClass("loading");
                        $('#sending_btn').html('<div class="spinner-border text-primary" role="status">\n' +
                            '  <span class="sr-only">Loading...</span>\n' +
                            '</div>')
                    },
                    ajaxStop: function () {
                        // $("body").removeClass("loading");
                        $('#sending_btn').html("Send")
                    }
                });
            </script>
    @endpush

