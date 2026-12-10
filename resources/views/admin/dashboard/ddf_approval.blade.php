@extends('layouts.app')


@section('content')
      <div class="approval spd-page spd-advice-view">
           @if(\Illuminate\Support\Facades\Auth::user() && isset($advice_id))
          <p style="display: none" id="advice_id">{{$advice_id}}</p>
          @endif
        @include('layouts.page_header', ['title' => 'Finance sign-off', 'subtitle' => 'Review this bank advice and approve it to release it to the Chief Cashier.'])
        <p id="errors" class="errors"></p>
        @component('admin.dashboard.partials.advice_summary', ['records' => $advice_records, 'branch' => $branch_name, 'advice' => $advice])
            @if(\App\Support\Navigation::isFinanceApprover(\Illuminate\Support\Facades\Auth::user()->role->name))
                <button class="btn btn-primary hide_button" id="approve">Approve and sign</button>
                <span class="spd-pill spd-pill--green" id="approve_done" style="display: none">Signed</span>
            @endif
        @endcomponent
        <div class="">
            <div class="spd-letter">
                @include('admin.dashboard.partials.advice_letterhead', ['reference' => $advice->reference, 'date' => \Illuminate\Support\Carbon::parse($advice->advice_date)->isoFormat('DD-MMMM-YYYY')])

                <div class="spd-letter__address">
                    <span>THE BANK MANAGER</span>
                    <span id="the_bank">{{strtoupper($advice_records[0]->bank_name)}}</span>
                    <span id="the_branch">{{strtoupper($branch_name)}}</span>
                </div>
                <p class="spd-letter__intro">
                    WE ADVISE THAT WE HAVE ISSUED THE FOLLOWING CHEQUES ON OUR<br>
                    ACCOUNT NO. <span id="the_account">{{$advice_records[0]->account_number}}</span> TO THE PAYEES LISTED BELOW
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
                                    $('#approve_done').show()

                        }
                    }
                })




                // Signing happens on the server with the signed-in user's own signature.
                $('#approve').click(function(){
                    const button = $(this).prop('disabled', true)
                    $.ajax({
                        type: 'POST',
                        data: {advice_id},
                        url : '/admin/addDDFSign',
                        success : (response)=>{
                            $('#dd_sig').html(response.signature)
                            $('#dd_name').html(response.name)
                            $('#dd_role').html(response.role)
                            button.hide()
                            $('#approve_done').show()
                            // Notify the next signer in the background.
                            $.post('/admin/storeDDFSign', {advice_id})
                        },
                        error : (xhr)=>{
                            button.prop('disabled', false)
                            const message = xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'The advice could not be signed. Please try again.'
                            alertify.alert('Cannot sign', message)
                        }
                    })
                })

                // const saved_ddf = localStorage.getItem('ddf_sign')
                // const saved_ddf_name = localStorage.getItem('ddf_name')
                // $('#dd_sig').html(saved_ddf)
                // $('#dd_name').html(saved_ddf_name)
            })
        </script>
    @endpush

@endsection


