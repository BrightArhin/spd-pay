@extends('layouts.app')

@section('content')

    <div class="approval">
        <div class="container">

            <div class="container table-information">
                @if(sizeof($transactions) > 0)
                    <h2 style=" margin-top :10px; align-self: flex-start">Transactions For Your Attention </h2>
                @else
                    <h2>You currently have no transactions to work on</h2>
                @endif
                <div style="display: flex; justify-content: flex-end">
                    <button class="btn btn-success" id="allocate_all" style='display:none'>Allocate Selected</button>
                </div>
                <table class="table" style="margin-top: 10px">
                    <thead>
                    <tr>
                        <th></th>
                        <th>Date</th>
                         <th>Payee</th>
                        <th>Amount</th>
                        <th>Narration</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if($transactions)
                        @foreach($transactions as $transaction)
                            @if($transaction->status == 'PENDING')
                                <tr><td><input type="checkbox" class="multi" name="" id="{{$transaction->id}}" value="{{$transaction->id}}" onclick="logValue(this)"></td>
                                    <td>{{\Carbon\Carbon::parse( $transaction->created_at)->isoFormat('MMMM, DD YYYY')}}</td>
                                    <td style="font-weight:bold;">{{$transaction->payee ?  strtoupper($transaction->payee->name) : 'Payee Not Allocated'}}</td>
				    <td>GH¢ {{number_format($transaction->amount,2)}}</td>
				    @if($transaction->narration)
                                    <td>{{$transaction->narration}}</td>
				    @else
                                    <td></td>
                                    @endif
                                    <td><a href={{route('admin.transactions.transDetails',['id'=>$transaction->id] )}} class="link"><button class="btn btn-info">View</button></a></td>
                                </tr>
                            @endif
                        @endforeach
                    @endif

                    </tbody>
                </table>

            </div>
        </div>
    </div>

    <div class="modal fade" id="bank_modal" tabindex="-1" role="dialog" aria-labelledby="PV_ModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="PV_ModalLabel">Bank Allocation </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div id="modalBody" class="modal-body" style="">
                    <form  method="POST" action="save_cashier_info" id="all_form">
                        <div class="form-group col-sm-12" id="bank_field">
                            {!! Form::label('bank_id', 'Bank :') !!}
                            {!! Form::select('bank_id', $banks, '',  ['class' => 'form-control', 'placeholder'=>'Please Select ...', 'required']) !!}
                        </div>
                        <div class="form-group col-sm-12" id="bank_account_field">
                            {!! Form::label('branch_id', 'Branch:') !!}
                            <select name="branch_id" id="branch_id" class="form-control" required ></select>

                        </div>

                        
                        @csrf
                        <div class="form-group col-sm-12" id="bank_account_field">
                            {!! Form::label('bank_account_id', 'Bank Account:') !!}
                            <select name="bank_account_id" id="bank_code" class="form-control" required ></select>
                        </div>

                        <div class="form-group col-sm-6" id="question_field" style="margin-left: 20px">
                            <input type="checkbox" name="is_online" id="is_online" class="form-check-input">
                            <label for="is_online" class="form-check-label" style="color: #2489C5">Online Payment?</label>
                        </div>

                        <!-- Submit Field -->
                        <div class="form-group col-sm-12" id="btns_field">
                            {!! Form::submit('Allocate', ['class' => 'btn btn-success']) !!}
                            <a href="" class="btn btn-danger"  data-dismiss="modal">Cancel</a>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        $(function(){

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })


            let trans
            let bank_id
            let branch_id
            let bank_account_id

            $('#allocate_all').click(()=>{
               trans = return_all_trans()
		  $("#all_form").trigger("reset")
                $('#bank_modal').modal('show')
            })



	   var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            // console.log(checkboxes) ;
            var checkedOne = Array.prototype.slice.call(checkboxes).some(x => x.checked);

            if(checkedOne){
                $('#allocate_all').show()
            }else{
                $('#allocate_all').hide()
            } var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            // console.log(checkboxes) ;
            var checkedOne = Array.prototype.slice.call(checkboxes).some(x => x.checked);

            if(checkedOne){
                $('#allocate_all').show()
            }else{
                $('#allocate_all').hide()
            }



           $('.multi').click(function(){
                var checkboxes = document.querySelectorAll('input[type="checkbox"]');

                var checkedOne = Array.prototype.slice.call(checkboxes).some(x => x.checked);

                if(checkedOne){
                    $('#allocate_all').show()
                }else{
                    $('#allocate_all').hide()
                }
            });

            $('#bank_id').change(function(){
                $('#branch_id').html('')
                 bank_id = $('#bank_id').val()
                $.ajax({
                    type: "POST",
                    url: '/admin/getBankBranches',
                    data: {bank_id},
                    success: (response) => {
                        if(response.hasOwnProperty('success')){
                            $('#branch_id').append($('<option>', {
                                value: "",
                                text: "Select"
                            }))
                            const {branches} = response.success

                            branches.forEach(branch => {
                                if(!branch.name.toLowerCase().includes('CALL'.toLowerCase())){
                                    $('#branch_id').append($('<option>', {
                                        value: branch.id,
                                        text: branch.name
                                    }))
                                }

                            })
                        }

                    }
                })
            })



            $('#branch_id').change(() => {
                $('#bank_code').html('')
                 branch_id = $('#branch_id').val()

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

                            const {bank_accounts} = response.success

                            console.log(bank_accounts)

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

            $('#bank_code').change(function(){
                bank_account_id = $('#bank_code').val()
            })



            $('#all_form').submit(function (event) {
                event.preventDefault();
                let is_online
                if($('#is_online').is(':checked')){
                    is_online = "on"
                }else{
                    is_online = "off"
                }
               // console.log(is_online)
                $.ajax({
                    type : 'POST',
                    url :'/admin/approve_all',
                    data : {trans,bank_account_id,bank_id,branch_id,is_online},
                    success : (response)=>{
                        // $('#all_form').trigger('reset')
                        // $('#bank_modal').modal('hide')
                        // swal({
                        //     title: "Success",
                        //     text: "Bank Allocated to transactions successfully",
                        //     icon: "success",
                        // }).then(()=>{
                        //     window.location.reload()
                        // });
                        console.log(response.success)

                    }
                })

            })



        })
    </script>
@endpush()
