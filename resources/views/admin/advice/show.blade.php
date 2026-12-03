@extends('layouts.app')


@section('content')
    <div class="approval spd-page spd-advice-view">
        @if(\Illuminate\Support\Facades\Auth::user() && isset($advice_id))
            <p style="display: none" id="advice_id">{{$advice_id}}</p>
        @endif
        @include('layouts.page_header', ['title' => 'Bank advice', 'subtitle' => 'A generated bank advice and its signatures.'])
        <p id="errors" class="errors"></p>
        <div class="rep spd-letter">
            <div class="">
                @include('admin.dashboard.partials.advice_letterhead', ['reference' => $advice->reference, 'date' => \Illuminate\Support\Carbon::parse($advice->advice_date)->isoFormat('DD-MMMM-YYYY')])

                <div class="spd-letter__address">
                    <span>THE BANK MANAGER</span>
                    <span id="the_bank">{{strtoupper($result_records[0]->bank_name)}}</span>
                    <span id="the_branch">{{strtoupper($branch_name)}}</span>
                </div>
                <p class="spd-letter__intro">
                    WE ADVISE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR<br>
                    ACCOUNT NO. <span id="the_account">{{$result_records[0]->account_number}}</span> TO THE PAYEES LISTED BELOW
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
                <div class="spd-letter__sign">
                    <div class="finance">
                            <span class="spd-letter__sign-title">CERTIFIED BY</span>
                            <span id="dd_sig"></span>
                            <span id="dd_name"></span>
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

            <form action="">
                <input name="_token" type="hidden">
            </form>

            
        </div>
         @if(Auth::user())
                @if(Auth::user()->role->name == "Chief Cashier")
                <div class="buttons">
                <div class="row">
                    <div class="col-sm-3">
                        <button class="btn btn-primary" id="bank">Re-send Bank Email</button>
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


