@extends('layouts.app')


@section('content')
    <div class="advice-report">
        <div class="container bank-form ">
{{--            {!! Form::open(['method'=>'POST', 'route'=>'admin.acc_summary','class'=>'form-inline' ,'id'=>'acc_report_form'  id='acc_report_form']) !!}--}}
            <form action="/admin/acc_summary" method="POST" class="form-inline" id='acc_report_form'>
                @csrf
            <div style="padding: 20px 20px;margin: 0 auto; border: 1px solid lightgray; border-radius: 10px">
                <table>
                    <tbody>
                    <tr>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Year</div>
                                </div>
                                <select name="year" id="year" class="form-control">
                                    <option value="">Select Financial Year</option>
                                </select>
                            </div>
                        </td>
                        <td>
                            <div class="input-group mb-2 mr-sm-2" id="date_field">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">Day</div>
                                </div>
                                <input type="date" name="date" id="date" class="form-control" required>
                            </div>
                        </td>
                    </tr>


                    <tr>
                        <td colspan="2">
                            <button type="submit" class="btn mb-2" style="background-color: #eaad00; color: white; margin-left: 118px">GENERATE REPORT</button>
                        </td>
                        <td></td>
                    </tr>
                    </tbody>
                </table>
            </div>

{{--            <p style="display: none">{{$year->end}}</p>--}}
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

{{--                            <h4 class="acc_header">--}}
{{--                                DAILY CASHBOOK BALANCES AS AT <span id="daily">{{\Carbon\Carbon::parse(\Carbon\Carbon::now())->isoFormat('DD-MMMM-YYYY')}}</span> FOR THE <span id="f_year">FINANCIAL YEAR</span>--}}
{{--                            </h4>--}}
                        </div>
                    </div>


                    <div class="row">

                        <div class="container  table-responsive">
                            <table class="table table-bordered" id="summaryTable">
                                <thead id="d_header">
                                <tr>
                                    <th colspan="7">
                                       <p class="" style="font-size:22px; padding: 6px 43px"> DAILY CASHBOOK BALANCES AS AT <span id="daily">{{\Carbon\Carbon::parse(\Carbon\Carbon::now())->isoFormat('DD-MMMM-YYYY')}}</span> FOR THE <span id="f_year">{{$f_year}}</span>FINANCIAL YEAR</p>
                                    </th>
                                </tr>
                                <tr>

                                    <th>BANK</th>
                                    <th>NAME OF ACCOUNT</th>
                                    <th>ACCOUNT NUMBER</th>
                                    <th>BALANCE B/F(GHS)</th>
                                    <th>RECEIPTS(GHS)</th>
                                    <th>PAYMENTS(GHS)</th>
                                    <th>BALANCE C/D(GHS)</th>
                                </tr>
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




            </form>
        </div>
    </div>

@endsection()

@push('scripts')
    <script>
        $(document).ready(function(){

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })
            let dateDropdown = document.getElementById('year');

            let currentYear = new Date().getFullYear() + 1;
            let earliestYear = 2021;

            while (currentYear >= earliestYear) {
                let dateOption = document.createElement('option');
                dateOption.text = currentYear;
                dateOption.value = currentYear;
                dateDropdown.add(dateOption);
                currentYear -= 1;
            }
        })
        $('#advice_data').html("")
        let markup =''
        let markup_2 = ''


        var today = new Date();
        var mdate = today.getFullYear()+'-'+(today.getMonth()+1)+'-'+today.getDate();

        $("#excel").click(function(){
            $('#summaryTable').tableExport({
                formats:["xls"],
                trimWhitespace: true
            })
        })

        $('#acc_report_form').submit(function (e) {
            let date = $('#date').val();
            let year = $('#year').val();
            if($('#date').val()){
                $('#daily').text(moment(date).format('DD-MMMM-YYYY'))
            }

            if($('#year').val()){
                const f_year = ($('#year').val() -1)+'/'+$('#year').val()
                $('#f_year').text(f_year)
            }

          e.preventDefault()
            $('#advice_data').html('')
            $('#errors').hide()
            // $('#download').hide()
            let bf_sum = 0;
            let bc_sum =0;
            let bf =0;
            let bc = 0;
            $('#excel').hide()
            markup=''
            markup_2 = ""
            $('.report-content').hide();
            $.ajax({
                type: 'POST',
                url : '/admin/acc_summary',
                data : {date, year},
                success : (response)=>{
                    if(response.hasOwnProperty('success')){
                      const  result = Object.values(response.success)
                        console.log(result)
                       result.forEach(balance =>{
                           if(balance.balance_bf == ""){
                               bf = 0;
                           }else{
                               bf = balance.balance_bf.replace(/,/g,'')
                           }

                           if(balance.balance_cd == ""){
                               bc = 0;
                           }else{
                               bc = balance.balance_cd.replace(/,/g,'')
                           }



                           bf_sum+= parseFloat(bf)
                           bc_sum += parseFloat(bc)
                           // console.log(parseFloat(bf_sum))

                            markup+=`
                              <tr>
                                 <td>${balance.bank}</td>
                                 <td>${balance.branch}</td>
                                 <td>${balance.account_number}</td>
                                 <td>${balance.balance_bf}</td>
                                 <td>${balance.receipts === '0.00' ? '' :balance.receipts}</td>
                                 <td>${balance.payments === '0.00' ? '' :balance.payments}</td>
                                 <td>${balance.balance_cd}</td>
                              </tr>
                            `


                        })

                        markup_2 = `
                        <tr>
                                 <td></td>
                                 <td></td>
                                 <td style="font-weight: bold">Total</td>
                                 <td><span class="totals">${new Intl.NumberFormat('en-GH',{maximumFractionDigits:    2}).format( parseFloat(bf_sum).toFixed(2))}</span></td>
                                 <td></td>
                                 <td></td>
                                 <td><span class="totals">${new Intl.NumberFormat('en-GH',{maximumFractionDigits:    2}).format( parseFloat(bc_sum).toFixed(2))}</span></td>
                        </tr>
                        `
                        $('#advice_data').append(markup);
                        $('#advice_data').append(markup_2);
                        $('.report-content').show();
                        // $('#download').show()
                        $('#excel').show()
                    }else{
                        $('.report-content').hide()
                        $('#errors').text(response.error)
                        $('#errors').show()
                    }
                }
            })
        })


    </script>
@endpush
