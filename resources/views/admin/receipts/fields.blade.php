<div class="form-group col-sm-6" id="date_field">
    {!! Form::label('receipt_date', 'Receipt Date:') !!}
    <input type="date" name="receipt_date" id="receipt_date" class="form-control" value="{{ isset($receipt) && $receipt->receipt_date ? \Carbon\Carbon::parse($receipt->receipt_date)->toDateString() : date('Y-m-d') }}">
</div>

@push('scripts')
    <script type="text/javascript">
        $('#receipt_date').datetimepicker({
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

<!-- Payment Mode Field -->
<div class="form-group col-sm-6">
    {!! Form::label('payment_mode', 'Payment Mode:') !!}
    {!! Form::select('payment_mode', [''=>'Select','CHEQUE' => 'Cheque','CASH'=>'Cash'], null, ['class' => 'form-control' , 'required']) !!}
</div>

{{--<p style="display: none" id="receipt_number">{{'CB '.sprintf("%06d", $last_increment+1)}}</p>--}}
@if(!Request::is('admin/receipts/*/edit'))
<input type="hidden" id="receipt_number" name="receipt_number" value="{{'CB '.sprintf("%06d", $last_increment+1)}}">
@endif
<!-- Cheque No Field -->
<div class="form-group col-sm-6" style="display: none" id="cheque_field">
    {!! Form::label('cheque_no', 'Cheque No:') !!}
    {!! Form::text('cheque_no', null, ['class' => 'form-control']) !!}
</div>

<!-- Account Code Field -->
<div class="form-group col-sm-6">
    {!! Form::label('payee', 'Received From:') !!}
    {!! Form::text('payee', null, ['class' => 'form-control', 'required']) !!}
</div>

@if(Request::is('admin/receipts/*/edit'))
 <p id="acc_name" style="display: none">
     @if($receipt->receipt_code()->exists())
         {{$receipt->receipt_code->name}}
      @endif
 </p>
 <div class="form-group col-sm-6">
     {!! Form::label('account_code_id', 'Account Code:') !!}
     {!! Form::text('account_code_id', null, ['class' => 'form-control', 'value'=>"", 'required']) !!}
 </div>
 <ul id="search_result">

 </ul>



     <div class="form-group col-sm-6" id="account_type_field">
         {!! Form::label('bank', 'Bank:') !!}
         <select name="bank" id="bank_id" class="form-control">
             @if($receipt->banks)
                 <option disabled="true" class="form-control" value="{{$receipt->bank}}" selected="true">{{$receipt->banks->name}}</option>
             @endif
             <option class="form-control" value="">Undo Selection</option>
             @foreach($banks as $id => $name)

                 <option value="{{$id}}" name="">{{$name}}</option>

             @endforeach
         </select>
     </div>



     <div class="form-group col-sm-6" id="account_type_field">
         {!! Form::label('branch_id', 'Branch:') !!}
         <select name="branch" id="branch" class="form-control">
             @if($receipt->branches)
                 <option disabled="true" class="form-control" value="{{$receipt->branch}}" selected="true">{{$receipt->branches->name}}</option>
             @endif
             <option class="form-control" value="">Undo Selection</option>
             @foreach($branches as $id => $name)

                 <option value="{{$id}}" name="">{{$name}}</option>

             @endforeach
         </select>
     </div>



     <div class="form-group col-sm-6" id="account_type_field">
         {!! Form::label('bank_account', 'Bank Account:') !!}
         <select name="bank_account" id="bank_account" class="form-control">
             @if($receipt->bank_accounts)
                 <option disabled="true" class="form-control" value="{{$receipt->bank_account}}" selected="true">{{$receipt->bank_accounts->account_number}}</option>
             @endif
             <option class="form-control" value="">Undo Selection</option>
             @foreach($the_accounts as $id => $account_number)

                 <option value="{{$id}}" name="">{{$account_number}}</option>

             @endforeach
         </select>
     </div>


 <div class="form-group col-sm-6" id="remark_field">
     {!! Form::label('narration', 'Narration/Purpose:') !!}
     {!! Form::textArea('narration', null, ['class' => 'form-control','required','rows'=>5, 'placeholder'=>'Enter Narration' ]) !!}
 </div>

@else
    <div class="form-group col-sm-6">
        {!! Form::label('account_code_id', 'Account Code:') !!}
        {!! Form::text('account_code_id', null, ['class' => 'form-control', 'value'=>"", 'required']) !!}
    </div>

    <ul id="search_result">

    </ul>

    <div class="form-group col-sm-6" id="bank_field">
        {!! Form::label('bank', 'Bank:') !!}
        {!! Form::select('bank', $banks, '', ['class' => 'form-control', 'placeholder'=>'Select', "id"=>"bank", 'required']) !!}
    </div>

    <div class="form-group col-sm-6" id="branch_field">
        {!! Form::label('branch', 'Bank Branch:') !!}
        <select name="branch" id="branch" class="form-control" required></select>
    </div>

    <div class="form-group col-sm-6" id="bank_account_field">
        {!! Form::label('bank_account', 'Bank Account :') !!}
        <select name="bank_account" id="bank_account" class="form-control" required></select>
    </div>


    <div class="form-group col-sm-6" id="question_field" style="margin-left: 20px">
        <input type="checkbox" name="isEstate" id="isEstate" class="form-check-input">
        <label for="isEstate" class="form-check-label" style="color: #2489C5">Payment relating to the estate department?</label>
    </div>

    <div class="form-group col-sm-6" id="remark_field">
        {!! Form::label('remark', 'Narration/Purpose:') !!}
        {!! Form::textArea('remark', null, ['class' => 'form-control','required','rows'=>5, 'placeholder'=>'Enter Narration' ]) !!}
    </div>

@endif
<!-- Account Code Field -->






<!-- Amount Field -->
<div class="form-group col-sm-6" id="amount_field">
    {!! Form::label('amount', 'Amount:') !!}
    {!! Form::number('amount', null, ['class' => 'form-control', 'placeholder'=>"0.00", 'required', 'name'=>'amount', 'min'=>'0', "step"=>"0.01", "pattern"=>"^\d+(?:\.\d{1,2})?$"]) !!}

</div>


<div class="form-group col-sm-6" id="remark_field">
    {!! Form::label('amount_in_words', 'Amount in words:') !!}
    {!! Form::textArea('amount_in_words', null, ['class' => 'form-control','required','rows'=>5, 'placeholder'=>'Enter the amount in words' ]) !!}
</div>


{{--<div class="form-group col-sm-12">--}}
{{--    <button onclick="receipt()"  style="display: inline" type="button" class="btn btn-success" id="printing">Print Receipt</button>--}}
{{--</div>--}}


<!-- Submit Field -->
<div class="form-group col-sm-12" id="btns_field" >
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
    <a href="{{ route('admin.receipts.index') }}" class="btn btn-secondary">Cancel</a>
</div>

<div class="receipt_body">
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
            <div class="line line_4"> <span class="text_info r_cheque_num" style="font-size: 18px" id="cheqeNo">cash</span></div>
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




@push('scripts')
    <script>

        const navToggle = document.querySelector('.navigation')
        const menuToggle =document.querySelector('#toggle');
        menuToggle.onclick= function(){
            popup.classList.toggle('active');
            var blur = document.getElementById('blur');
            blur.classList.toggle('active');
            var control_btn = document.getElementById('control_btn');
            control_btn.classList.toggle('active');
            location.reload(true)
        }

        const proToggle =document.querySelector('#print_receipt');
        function cancelPrint(){
            popup.classList.toggle('active');
            var blur = document.getElementById('blur');
            blur.classList.toggle('active');
            var control_btn = document.getElementById('control_btn');
            control_btn.classList.toggle('active');
        }
        function printpart () {
            var printwin = window.print();
        }

        document.getElementById("print_receipt").addEventListener("click", function(){
            printpart();
            cancelPrint();
            location.reload(true)
        });


        function numberToEnglish( n ) {

            var string = n.toString(), units, tens, scales, start, end, chunks, chunksLen, chunk, ints, i, word, words, and = 'and';

            /* Remove spaces and commas */
            string = string.replace(/[, ]/g,"");

            /* Is number zero? */
            if( parseInt( string ) === 0 ) {
                return 'Zero';
            }

            /* Array of units as words */
            units = [ '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen' ];

            /* Array of tens as words */
            tens = [ '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety' ];

            /* Array of scales as words */
            scales = [ '', 'Thousand', 'Million', 'Million', 'Trillion', 'Quadrillion', 'quintillion', 'sextillion', 'septillion', 'octillion', 'nonillion', 'decillion', 'undecillion', 'duodecillion', 'tredecillion', 'quatttuor-decillion', 'quindecillion', 'sexdecillion', 'septen-decillion', 'octodecillion', 'novemdecillion', 'vigintillion', 'centillion' ];

            /* Split user argument into 3 digit chunks from right to left */
            start = string.length;
            chunks = [];
            while( start > 0 ) {
                end = start;
                chunks.push( string.slice( ( start = Math.max( 0, start - 3 ) ), end ) );
            }

            /* Check if function has enough scale words to be able to stringify the user argument */
            chunksLen = chunks.length;
            if( chunksLen > scales.length ) {
                return '';
            }

            /* Stringify each integer in each chunk */
            words = [];
            for( i = 0; i < chunksLen; i++ ) {

                chunk = parseInt( chunks[i] );

                if( chunk ) {

                    /* Split chunk into array of individual integers */
                    ints = chunks[i].split( '' ).reverse().map( parseFloat );

                    /* If tens integer is 1, i.e. 10, then add 10 to units integer */
                    if( ints[1] === 1 ) {
                        ints[0] += 10;
                    }

                    /* Add scale word if chunk is not zero and array item exists */
                    if( ( word = scales[i] ) ) {
                        words.push( word );
                    }

                    /* Add unit word if array item exists */
                    if( ( word = units[ ints[0] ] ) ) {
                        words.push( word );
                    }

                    /* Add tens word if array item exists */
                    if( ( word = tens[ ints[1] ] ) ) {
                        words.push( word );
                    }

                    /* Add 'and' string after units or tens integer if: */
                    if( ints[0] || ints[1] ) {

                        /* Chunk has a hundreds integer or chunk is the first of multiple chunks */
                        if( ints[2] ||  (i+1) < chunksLen ) {
                            words.push( and );
                            and = '';
                        }

                    }

                    /* Add hundreds word if array item exists */
                    if( ( word = units[ ints[2] ] ) ) {
                        words.push( word + ' Hundred' );
                    }

                }

            }

            return words.reverse().join( ' ' ) + ' Ghana Cedis Only';

        }





        $(document).ready(function () {
            $('#account_code_id').val($('#acc_name').text())
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })


            let bank_id = ""
            let branch = ""
            let branch_id = ""
            let markup = ""

            $('#amount').keyup(function(){
                if($('#amount').length){
                    const value = numberToEnglish($('#amount').val())
                    $('#amount_in_words').val(value)
                }
            })

            $('#payment_mode').change(function () {
                if($(this).val() == 'CHEQUE'){
                    $('#cheque_field').show()
                }else{
                    $('#cheque_field').hide()
                }
            })

            $('#print_receipt').click(function(){
                $('#Receipt_Modal').modal('show')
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
                    data: {branch_id},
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

            $('#search_result').on("click", ".payee-list-item", function () {
                $('#account_code_id').val($(this).text())
                $('#account_code_id').attr('value', $(this).attr('id'))
                $('#search_result').html("")
                $('#search_result').hide()
                $('#cheque_no_field').show()
                $("#amount_field").show()
                $("#remark_field").show()
                $("#branch_field").show()
                $('#btns_field').show()
                $("#bank_field").show()
                $('#bank_account_field').show()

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
          let cheque_no = null;
            $('#receipt_form').submit(function(event){
                event.preventDefault()
                const bank = $('#bank').val()
                const bank_account = $('#bank_account').val()
                const branch = $('#branch').val()
                const amount = $('#amount').val()
                const amount_in_words = $('#amount_in_words').val()
                const receipt_number = $('#receipt_number').val()
                const account_code_id = $('#account_code_id').attr('value')
                const remark = $('#remark').val()
                console.log(account_code_id);
                const payment_mode = $('#payment_mode').val()
                const payee = $('#payee').val();
                const receipt_date = $('#receipt_date').val()
                const isEstate = $('#isEstate').is(':checked') ? 'on' : 'off'
                if(payment_mode === 'CHEQUE'){
                     cheque_no = $('#cheque_no').val()
                }else{
                    cheque_no = null
                }

                $.ajax({
                    type : 'POST',
                    url : '/admin/receipts',
                    data : {
                        bank,
                        branch,
                        bank_account,
                        account_code_id,
                        payment_mode,
                        receipt_number,
                        amount_in_words,
                        cheque_no,
                        amount,
                        payee,
                        remark,
                        receipt_date,
                        isEstate
                    },
                    success: (response)=>{
                        if(response.hasOwnProperty('success')){
                            receipt()
                        }
                    }
                })
            })

        })
    </script>
@endpush
