<!-- Reference Code Field -->
<div class="form-group col-sm-6">
    {!! Form::label('transcode', 'Reference Code:') !!}
    {!! Form::text('transcode', null, ['class' => 'form-control']) !!}
</div>

@csrf

<ul id="search_result"></ul>

<!-- Payee Name Field -->
<div class="form-group col-sm-6" id="payee_name_field" style="display: none">
    {!! Form::label('payee_name', 'Payee Name:') !!}
    {!! Form::text('payee_name', null, ['class' => 'form-control', 'disabled','id'=>'payee_name']) !!}
</div>

{{--Amount Field--}}
<div class="form-group col-sm-6" id="amount_field" style="display: none">
    {!! Form::label('amount', 'Amount:') !!}
    {!! Form::text('amount', null, ['class' => 'form-control', 'disabled', 'id'=>"amount"]) !!}
</div>

<div class="form-group col-sm-6" id="question_field" style="margin-left: 20px">
    <input type="checkbox" name="question" id="question" class="form-check-input">
    <label for="question" class="form-check-label" style="color: #2489C5">Is the recipient same as the payee?</label>
</div>

<!-- Recipient Name Field -->
<div class="form-group col-sm-6" id="recipient_field">
    {!! Form::label('recipient_name', 'Receipient Name:') !!}
    {!! Form::text('recipient_name', null, ['class' => 'form-control']) !!}
</div>

<!-- Phone Number Field -->
<div class="form-group col-sm-6" id="phone_number_field">
    {!! Form::label('phone_number', 'Phone Number:') !!}
    {!! Form::text('phone_number', null, ['class' => 'form-control']) !!}
</div>

<!-- Receipt Number Field -->
<div class="form-group col-sm-6" id="recipient_number_field">
    {!! Form::label('receipt_number', 'Receipt Number:') !!}
    {!! Form::text('receipt_number', null, ['class' => 'form-control']) !!}
</div>


<div class="form-group col-sm-6" id="file_field">
    {!! Form::label('file', 'Upload Receipt:') !!}
    {!! Form::file('file', null, ['class' => 'form-control', 'name'=>'file']) !!}
</div>


@if(\Illuminate\Support\Facades\Session::get('refcode_duplicate'))
    <p style="color: red">{{\Illuminate\Support\Facades\Session::get('refcode_duplicate')}}</p>
@endif



<!-- Submit Field -->
<div class="form-group col-sm-12" id="button_field">
    {!! Form::submit('Save', ['class' => 'btn btn-primary','id'=>'cheque_submit']) !!}
    <a href="{{ route('admin.chequeRecievals.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function () {

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('#cheque_submit').click(function(){
                $(this).prop('disabled', true)
                $('#cheque_form').submit()
            })

            let name, number;

            $('#question').click(function(){
              if($(this).is(':checked')){
                $('#recipient_name').attr('disabled', 'disabled')
                  $('#recipient_name').val(name)

                $('#phone_number').attr('disabled', 'disabled')
                  $('#phone_number').val(number)
              }else{
                  $('#recipient_name').removeAttr('disabled')
                  $('#phone_number').removeAttr('disabled')
                  $('#recipient_name').val('')
                  $('#phone_number').val('')
              }
            })

            let markup=""


            $('#transcode').keyup(function(){
                const searchTerm = $('#transcode').val()

                $.ajax({
                    type: "POST",
                    url: '/findRef',
                    data: {searchTerm},
                    success: (response) => {
                        if(response.hasOwnProperty('trans')){
                            $('#search_result').html("")
                            const {trans} = response
                            if(trans.length){
                                let markup_1= ""


                                markup_1+=`<li  id=${trans.id}  class="payee-list-item">${trans.transcode}</li>`
                                $('#search_result').removeClass("small_results")
                                $('#search_result').addClass("search_result")
                                $('#search_result').append(markup_1)
                                $('#search_result').show()

                            }else{
                                $('#search_result').html("")
                                $('#search_result').removeClass("search_result")
                                $('#search_result').addClass('small_results')
                                $('#search_result').append(`<li id=${trans.id} class="payee-list-item">${trans.transcode}</li>`)
                            }

                        }else if(response.error === "No record found for the search string"){
                            console.log("An error has occurred");
			     $('#recipient_field').show()
                            $("#recipient_number_field").show()
                            $('#button_field').show()
                            $("#phone_number_field").show()
                           // $('#recipient_field').hide()
                           // $("#recipient_number_field").hide()
                           // $('#button_field').hide()
                           // $("#phone_number_field").hide()
                            $('#search_result').html('')
                            markup="";
                            markup+=`<li  class="error-item">${response.error}</li>`
                            $('#search_result').removeClass('search_result')
                            $('#search_result').addClass('small_results')
                            $('#search_result').show()
                            $('#search_result').append(markup)

                        }else{
                            $('#search_result').html('')
                            markup="";
                            markup+=`<li  class="error-item">${response.error}</li>`
                            $('#search_result').show()
                            $('#search_result').removeClass('search_result')
                            $('#search_result').addClass('small_results')
                            $('#search_result').append(markup)
			    $('#recipient_field').show()
                            $("#recipient_number_field").show()
                            $('#button_field').show()
                            $("#phone_number_field").show()
                        }

                    }
                })
            })


            $('#transcode').keyup(function(event){
                if(event.keyCode === 8 || event.keyCode === 46){
                    const searchTerm = $('#transcode').val()
                    $('#payee_name').val('')
                    $('#amount').val('')
                    $.ajax({
                        type: "POST",
                        url: '/findRef',
                        data: {searchTerm},
                        success: (response) => {
                            if(response.hasOwnProperty('trans')){

                                $('#search_result').html("")
                                $('#phone_number_field').show()
                                $("#recipient_field").show()
                                $("#recipient_number_field").show()
                                $('#button_field').show()
                                const {trans} = response
                                if(trans){
                                    let markup_1= ""


                                        markup_1+=`<li id=${trans.id} class="payee-list-item">${trans.transcode}</li>`

                                    $('#search_result').removeClass("small_results")
                                    $('#search_result').addClass("search_result")
                                    $('#search_result').append(markup_1)
                                    $('#search_result').show()
                                }
                                else{
                                    $('#search_result').removeClass("search_result")
                                    $('#search_result').addClass("small_results")
                                    $('#search_result').html("")
                                    $('#search_result').append(`<li id=${trans.id} class="payee-list-item" >${trans.transcode}</li>`)
                                    $('#search_result').show()
                                }

                            }
                            else{

                                $('#search_result').html('')
                                markup="";
                                markup+=`<li  class="error-item">${response.error}</li>`
                                $('#search_result').removeClass("search_result")
                                $('#search_result').addClass("small_results")
                                $('#search_result').append(markup)
                                $('#search_result').show()
                                $('#phone_number_field').show()
                                $("#recipient_field").show()
                                $("#recipient_number_field").show()
                                $('#button_field').show()
                            }

                        }

                    })
                }
            })


            $('#search_result').on("click",".payee-list-item",function(){
                $('#transcode').val($(this).text() )
                $('#transcode').attr('value',$("#transcode").val() )
                $('#search_result').html("")
                $('#search_result').hide()
                const refcode = $('#transcode').val()
                $.ajax({
                    type: "POST",
                    url: '/getTransaction',
                    data: {refcode},
                    success: (response) => {
                       if(response.hasOwnProperty("success")){
                           const {payee_name, amount, phone_number} = response.success
                           name = payee_name
                           number = phone_number
                           $('#payee_name_field').show()
                           $('#amount_field').show()
                           $('#payee_name').val(payee_name)
                           $('#amount').val(new Intl.NumberFormat('en-GH', { style: 'currency', currency: 'GHS' }).format(amount))
                       }
                    }
                })

            })
        })
    </script>
@endpush
