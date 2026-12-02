@extends('layouts.app')


@section('content')
    <div class="approval" style="font-variant:normal">
        @if(\Illuminate\Support\Facades\Auth::user() && isset($advice_id))
            <p style="display: none" id="advice_id">{{$advice_id}}</p>
        @endif
        <p id="errors" class="errors"></p>
        <div class="rep">
            <div class="">
                <div  style="margin-left: 20px">
                    <table>
                        <tr>
                            <td>
                                <div class="logo-content">
                                    <img  class="the_logo" src="{{asset('img/spd.png')}}" alt="">
                                    <p class="reply-text ">IN YOUR REPLY</p>
                                    <p class="reply-text reply-text-extended">PLEASE QUOTE : <span style="color: black;font-family: Arial,sans-serif" id="refcode">{{$advice->reference}}</span></p>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <h3 class="leter-heading">SEED PRODUCTION DIVISION </h3>
                                    <p class="align-middle u-margin-bottom">(COCOA HOUSE)</p>
                                    <p class="align-middle u-margin-bottom">P.O.BOX 933</p>
                                    <p class="align-middle u-margin-bottom">ACCRA</p>
                                    <p class="align-middle u-margin-bottom">GHANA</p>
                                </div>
                            </td>
                            <td>
                                <div class="contact-block">
                                    <p class="u-margin-bot">P.O.Box 3197</p>
                                    <p class="u-margin-bot">Accra - Ghana</p>
                                    <p class="u-margin-bot">Tel:233-302-661236</p>
                                    <p class="u-margin-bot">Email: info.spd@cocobod.gh</p>
                                    <p class="u-margin-bot">Fax: 233-32-668698</p>
                                    <p class="u-margin-bot">CABLE: COCOBOD,ACCRA</p>
                                    <p class="u-margin-top">DATE : <span style="color: black;font-family: Arial,sans-serif; font-weight: bold">{{Illuminate\Support\Carbon::parse( $advice->advice_date)->isoFormat('DD-MMMM-YYYY')}}</span> </p>
                                </div>
                            </td>
                        </tr>
                    </table>
                    {{--                    <div class="row">--}}
                    {{--                        <div class="col-sm-3">--}}
                    {{--                            --}}
                    {{--                        </div>--}}
                    {{--                        <div class="col-sm-6">--}}
                    {{--                          --}}
                    {{--                        </div>--}}
                    {{--                        <div class="col-sm-3 contact">--}}
                    {{--           --}}
                    {{--                        </div>--}}

                    {{--                    </div>--}}
                </div>



                <div class="row">
                    <div class="col-sm-6 salutation_block the_manager">
                        <span>THE BANK MANAGER</span><br>
                        <span id="the_bank">{{strtoupper($result_records[0]->bank_name)}}</span><br>
                        <span id="the_branch">{{strtoupper($branch_name)}}</span><br>
                    </div>
                </div>
                <br>
                <div class="row">
                    <div class="col-sm-6 salutation_block">
                        <span>WE ADVICE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR</span><br>
                        <span>ACCOUNT N0.  <span id="the_account">{{$result_records[0]->account_number}}</span>   TO THE PAYEES LISTED BELOW</span>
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
                        @foreach($result_records as $record)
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
                            <span>CERTIFIED BY</span><br><br>
                            <span id="dd_sig"></span><br>
                            <span id="dd_name"></span>
                            <span id="dd_role"></span>

                        </div>
                    </div>
                    <div class="col-sm-6" style="text-align: left;  font-weight: bold">
                        <div class="cashier">
                            <span>PREPARED BY</span><br>
                            <span id="cc_sig"></span>
                            <span id="cc_name"></span>
                            <span id="cc_role"></span>

                        </div>
                    </div>
                </div>
            </div>

            <form action="">
                <input name="_token" type="hidden">
            </form>

            
        </div>
         @if(Auth::user())
                @if(Auth::user()->role->name == "Chief Cashier")
                <div class="buttons">
                <div class="row">
                    <div class="col-sm-3">
                        <button class="btn " style="background-color: hotpink;color: white;" id="bank">Re-send Bank Email</button>
                    </div>
                </div>
                </div>
               @endif
               @endif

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

                $('#approve').show()
                let advice_id = $('#advice_id').text()

                $.ajax({
                    type: 'POST',
                    data: {advice_id},
                    url : '/checkCCSign',
                    success :(response)=>{
                        if(response.cc_signed == 1){

                            $('#cc_sig').html(response.signature)
                            $('#cc_name').html(response.name)
                            $('#cc_role').html(response.role)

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
                            $('#dd_role').html(response.role)
                            $('#approve').hide()

                        }
                    }
                })




                let role= "";
                let signature = "" ;
                let name = "";
                $('#approve').click(function(){

                    console.log(advice_id)
                    $.ajax({
                        type: 'POST',
                        data: {advice_id},
                        url : '/admin/addDDFSign',
                        success : (response)=>{
                            if(response.hasOwnProperty('director_signature')){
                                signature='<img width="200" height=100 src='+'{{asset("storage/uploads")}}/'+response.director_signature+'>'
                                name = '<p>{{\Illuminate\Support\Facades\Auth::user()->name}}</p>'
                                role = '<p>{{strtoupper(\Illuminate\Support\Facades\Auth::user()->role->name)}}</p>'
                                $.ajax({
                                    type: 'POST',
                                    data: {advice_id, signature, name,role},
                                    url : '/admin/storeDDFSign',
                                    success : (response)=>{
                                        console.log('It worked')
                                    }
                                })

                                $('#dd_sig').html(signature)
                                $('#dd_name').html(name)
                                $('#dd_role').html(role)
                                $('#approve').hide()
                                // console.log(signature)
                            }else{
                                console.log(response.error)
                            }
                        }
                    })

                })

                // const saved_ddf = localStorage.getItem('ddf_sign')
                // const saved_ddf_name = localStorage.getItem('ddf_name')
                // $('#dd_sig').html(saved_ddf)
                // $('#dd_name').html(saved_ddf_name)
		
                    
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
                },
                ajaxStop: function(){
                    $("body").removeClass("loading");
                }
            }); 
      
        </script>
    @endpush

@endsection


