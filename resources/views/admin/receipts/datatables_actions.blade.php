{!! Form::open(['route' => ['admin.receipts.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.receipts.show', $id) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>
    <a href="{{ route('admin.receipts.edit', $id) }}" data-spd-modal="Edit receipt" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
    @csrf
    @if(Auth::user()->role->name == 'Admin')
        {!! Form::button('<i class="fa fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-ghost-danger',
            'onclick' => "return confirm('Are you sure?')"
        ]) !!}
    @endif
    <a href="" name="{{$id}}" class='btn btn-ghost-warning'>
        <i class="fa fa-print"></i>
    </a>
</div>
{!! Form::close() !!}

<div class="receipt_body" style="display:none">
   <div id="blur" class="background_container">
        {{--    <button type="button" onclick="toggle()" >Print</button>--}}
    </div>
    <div id="popup" class="receipt">
        <div class="heading">GHANA COCOA BOARD</div>
        <div class="logo-box">
            <img src="{{asset('img/logo-cocobod.png')}}" alt="logo">
        </div>
        <h4 id="r_num">CB <span>0005111</span></h4>
        <div class="official_receipt"><h3>Official Receipt</h3></div>
        <div class="date">
            <span>Accra</span>
            <input type="date" class="date_input" id="r_date" >
        </div>
        <div class="form">
            <div class="first_block zero">
                <h3 class="received_from">RECEIVED FROM  </h3>
                <div class="line line_1"><span class="info-part receiver_name" id="r_name">Bright Coding Academy</span></div>
            </div>
            <div class="first_block one">
                <h3 class="payment_text">Sum of</h3>
                <div class="line line_2"> <span class="info-part text_info r_amount_in_words" id="amount">five hundred Ghana cedis only</span></div> <span class="payment_text">Cedis</span>
            </div>
            <div class="first_block pes">
                <div class="line line_pes"></div> <span class="payment_text">Pesewas</span>
            </div>
            <div class="first_block two">
                <h3 class="payment_text">Payment of </h3>
                <div class="line line_3"><span class="info-part text_info r_description" id="payment_description">Renewal of cocoa Dealer's license for 2021-2022 cocoa season</span></div>
            </div>
            <div class="first_block three">
                <h3 class="payment_text">Cheque No </h3>
                <div class="line line_4"> <span class="text_info r_cheque_num"  style="font-size: 18px" id="cheqeNo">cash</span></div>
            </div>
            <div class="signature"><span></span></div>
            <div class="amount_figures">
                <h3 ><span style="font-weight: bold">GHC</span><span  id="r_amount_figures">500</span></h3>
            </div>
            <div class="dash dash_1"></div>
            <div class="dash dash_2"></div>
            <div class="dash dash_3"></div>
            <div class="dash dash_4"></div>
            <div class="dash dash_5"></div>
            <div class="footer_note">
                <span>No receipt is valid unless on this printed form</span>
            </div>
        </div>

    </div>
    <div  id="control_btn">
        <button type="button" class="btn btn-success"  id="print_receipt">Print</button>
        <button type="button" id="toggle" class="btn btn-danger">Cancel</button>
    </div>
</div>


    <script>




        $(document).ready(function(){
            const proToggle =document.querySelector('#print_receipt');
            function cancelPrint(){
                popup.classList.toggle('active');
                var blur = document.getElementById('blur');
                blur.classList.toggle('active');
                var control_btn = document.getElementById('control_btn');
                control_btn.classList.toggle('active');
            }
            document.getElementById("print_receipt").addEventListener("click", function(){
                printpart();
                cancelPrint();
            });
            function printpart () {
                var printwin = window.print();
            }
            // console.log('I have been fired')
            $('#toggle').click(function () {
                $('.receipt_body').hide()
            })
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })
            $('[name="{{$id}}"]').click(function(event){

                event.preventDefault()
                const id = {{$id}}
                $.ajax({
                    type :'POST',
                    data: {id},
                    url :'/reprint_receipt',
                    success: (response)=>{
                         if(response.hasOwnProperty('success')){
                             $('.receipt_body').show()
                             var blur = document.getElementById('blur');
                             blur.classList.toggle('active');
                             var popup = document.getElementById('popup');
                             popup.classList.toggle('active');
                             var control_btn = document.getElementById('control_btn');
                             control_btn.classList.toggle('active');

                             $('#r_num').text(response.success.receipt_number)
                             $('#r_name').text(response.success.payee)
                             $('.r_amount_in_words').text(response.success.amount_in_word)
                             $('.r_description').text(response.success.narration)
                             if( response.success.payment_mode === 'CHEQUE'){
                                 $('.r_cheque_num').text(response.success.cheque_no)
                             }else{
                                 $('.r_cheque_num').text('CASH')
                             }
                             $('#r_date').val(response.success.receipt_date)
                             $('#r_amount_figures').text(new Intl.NumberFormat('en-GH',{maximumFractionDigits:    2}).format(response.success.amount))
                         }
                    }
                })
            })
        })
    </script>

