@extends('layouts.app')


@section('content')
      <div class="approval">
          @if(\Illuminate\Support\Facades\Auth::user() && isset($advice_id))
          <p style="display: none" id="advice_id">{{$advice_id}}</p>
          @endif
        <p id="errors" class="errors"></p>
        <div class="">
            <div class="rep">
                <div class="">
                <div style="margin-left: 20px">
                    <table>
                        <tr>
                            <td>
                                <div class="logo-content">
                                    <img  class="the_logo" src="{{asset('img/spd.png')}}" alt="">
                                    <p class="reply-text ">IN YOUR REPLY</p>
                                    <p class="reply-text reply-text-extended ">PLEASE QUOTE : <span style="color: black;font-family: Arial,sans-serif">{{$advice->reference}}</span></p>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column">
                                    <h3 style='margin-top:-70px;'  class="leter-heading">SEED PRODUCTION DIVISION </h3>
                                    <p style='font-size:24px;font-weight:bold' class="align-middle u-margin-bottom">(COCOBOD)</p>
                                  
                                    
                                    
                                </div>
                            </td>
                            <td>
                                <div style="transform: translateY(-14px);" class="contact-block">
                                    <p class="u-margin-bot">P.O.Box 3197</p>
                                    <p class="u-margin-bot">Accra - Ghana</p>
                                    <p class="u-margin-bot">Tel : 233-302-661236</p>
                                    <p class="u-margin-bot">Email : info.spd@cocobod.gh</p>
                                    
                                    
                                    <p style="transform: translateY(47px)" class="u-margin-top">DATE : <span style="color: black; ;font-family: Arial; font-weight: bold">{{Illuminate\Support\Carbon::parse( $advice->advice_date)->isoFormat('DD-MMMM-YYYY')}}</span> </p>
                                </div>
                            </td>
                        </tr>
                    </table>

                </div>


                <div class="row">
                    <div class="col-sm-6 salutation_block the_manager">
                        <span>THE BANK MANAGER</span><br>
                        <span id="the_bank">{{strtoupper($advice_records[0]->bank_name)}}</span><br>
                        <span id="the_branch">{{strtoupper($branch_name)}}</span><br>
                    </div>
                </div>
                <br>
                <div class="row">
                    <div class="col-sm-6 salutation_block">
                        <span>WE ADVICE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR</span><br>
                        <span>ACCOUNT N0.  <span id="the_account">{{$advice_records[0]->account_number}}</span>   TO THE PAYEES LISTED BELOW</span>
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
                          @foreach($advice_records as $record)
                              <tr>
                                  <td>{{$record->date}}</td>
                                  <td>{{strtoupper($record->payee_name)}}</td>
                                  <td>{{$record->cheque_no}}</td>
                                  <td>{{number_format($record->amount,2)}}</td>
                              </tr>
                          @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="row test">
                    <div class="col-sm-6" style="font-weight: bold">
                        <div class="finance">
                            <span>CERTIFIED BY</span><br>
                            <span id="dd_sig"></span>
                            <span id="dd_name" ></span>
                            <span>ACCOUNTS MANAGER</span>
                        </div>
                    </div>
                    <div class="col-sm-6" style="text-align: left;  font-weight: bold">
                        <div class="cashier">
                            <span>PREPARED BY</span><br>
                            <span id="cc_sig"></span>
                            <span id="cc_name"></span>
                            <span>CHIEF CASHIER</span>
                        </div>
                    </div>
                </div>

            </div>
            </div>

            <form action="">
                <input name="_token" type="hidden">
            </form>

            <div class="buttons">
                <div class="row">
                    @if($advice->is_online === 'NO')
                    <div class="col-sm-3">
                        <button class="btn " style="background-color: hotpink;color: white;" id="bank">Send Bank Email</button>
                    </div>
                    @endif
                    <div class="col-sm-3">
                        @if($advice->is_online === 'NO')
                        <button class="btn" style="background-color: #2489C5;color: white; display: none" id="sms">Send SMS Alerts</button>
                        @else
                        <button class="btn" style="background-color: #2489C5;color: white;" id="sms">Send SMS Alerts</button>
                        @endif
                    </div>
                </div>
            </div>

        </div>


          <div class="sms-template">
              <h3 >SMS TEMPLATE</h3>
              <a href="#" class="badge badge-primary" id="temp_pay_name">Payee Name</a>
              <a href="#" class="badge badge-secondary" id="temp_phone_num">Payee Phone Number</a>
              <a href="#" class="badge badge-success" id="temp_amount">Amount</a>
              <a href="#" class="badge badge-danger" id="temp_cheque_no">Cheque no.</a>
              <a href="#" class="badge badge-danger" id="temp_trans_code">Cheque no.</a>

              <form action="{{route('admin.sms.sendSMS')}}" id="sms-form">
                  <div class="form-group">
                      {{--                            <label for="message_template">SMS Message</label>--}}
                      <p style="display: none" id="is_online">{{$advice->is_online}}</p>
                      <textarea name="message" class="form-control" id="message_template" rows="3" placeholder="Enter message body"></textarea>
                  </div>
                  @csrf
                  <button id="sending_btn" class="btn btn-success">Send SMS</button>
              </form>
          </div>

    <div class="toast" id="successToast" style="position: absolute; top: 80px; right: 10px;">
        <div class="toast-header">
            <strong class="mr-auto"><i class="fa fa-grav"></i> SMS Sending Report!</strong>
            <small>11 mins ago</small>
            <button type="button" class="ml-2 mb-1 close" data-dismiss="toast">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="toast-body">
            <div id="success_message"></div>
        </div>
    </div>

      </div>


    @push('scripts')

        <script>
            $(document).ready(function(){
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('input[name="_token"]').val()
                    }
                })
                let advice_id = $('#advice_id').text()

                $.ajax({
                    type: 'POST',
                    data: {advice_id},
                    url : '/checkCCSign',
                    success :(response)=>{
                        if(response.cc_signed == 1){

                            $('#cc_sig').html(response.signature)
                            $('#cc_name').html(response.name)
                            $('#cc_approve').hide()

                        }else{
                            console.log(response.error)
                        }
                    }
                })



                $.ajax({
                    type: 'GET',
                    data: {advice_id},
                    url : '/checkDDFSign',
                    context: document.body,
                    success :(response)=>{
                        if(response.dd_signed == 1){

                            $('#dd_sig').html(response.signature)
                            $('#dd_name').html(response.name)

                        }
                    }
                })

                let advicePayees;

                $('#sms').click(function () {
                    const is_online = $('#is_online').text()
                    if(is_online === "NO"){

                        $("#message_template").val("Dear[payee],\nYour cheque is ready.\n" +
                            "for [narration] \n"+
                            "Payment Number  [transcode] \n"+
                            "Proceed to SPD cash office with your receipt book and a valid  identification card");
                    }else{
                        $("#message_template").val("Dear[payee]\n" +
                            "Your bill GH¢ [amount] for the payment of [narration]..has been transferred into your account.\n" +
                            "The hard copies of your VAT certificate, withholding tax and payment vouchers can be picked up at cash office .\n" +
                            "kindly acknowledge receipt by bringing a hard copy of the receipt to the COCOBOD Cash Office.")
                    }
                    $(".sms-template").show()
                })

                $('#sms-form').submit(function (event) {
                    event.preventDefault()
                    $('#the_alert').hide()
                    const message =$('#message_template').val()

                    $.ajax({
                        type: 'POST',
                        data: {advice_id},
                        url : '/getSMSAdvice',
                        success :(response)=>{
                            if(response.hasOwnProperty('success')){
                                advicePayees = response.success
                                $.ajax({
                                    type: "POST",
                                    url: '/admin/sendSMS',
                                    data: {advicePayees, message, advice_id},
                                    success: (response) => {
                                        if(response.hasOwnProperty('success')){

                                            alertify.alert('Sending Sms To Payees in the background');
                                            $(".sms-template").hide()
					                       window.location=document.referrer;

                                        }else{
                                            console.log(response.error)
                                            alertify.alert(response.error);
                                        }

                                    }
                                })
                            }
                        }
                    })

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

$("#bank").click(function () {
  const advice_id = $('#advice_id').text()

  html2canvas($(".rep")[0], {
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
      pdfMake.createPdf(docDefinition).getBase64(function(encodedString){
                                const data = encodedString;

                                $.ajax({
                                    type : 'POST',
                                    url :'/sendBankEmail',
                                    data :{data, advice_id},
                                    success : (response)=>{
                                        if(response.hasOwnProperty('success')){
                                            alertify.alert('Email Sent to Bank successfully');
                                            $('#sms').show()
                                        }
                                    }
                                })
                            });
    }
  });
});








            })//DOC END

            $(document).on({
                ajaxStart: function(){
                    $("body").addClass("loading");
                    $('#sending_btn').html('<div class="spinner-border text-primary" role="status">\n' +
                        '  <span class="sr-only">Loading...</span>\n' +
                        '</div>')
                },
                ajaxStop: function(){
                    $("body").removeClass("loading");
                    $('#sending_btn').html("Send")
                }
            });
        </script>
    @endpush

@endsection


