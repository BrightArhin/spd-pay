@extends('layouts.app')


@section('content')
    <div class="container advice-report bank-form">
        <h3> {{$transaction->narration}}</span></h3>

        <table class="table table-striped">
        <tbody>
        <tr>
            <td>Voucher Received Date</td>
            <td>{{$transaction->v_date}}</td>
        </tr>
        <tr>
            <td>Payee</td>
            <td style="font-weight:bold">{{strtoupper($transaction->payee->name)}}</td>
        </tr>
        <tr>
            <td>Amount</td>
            <td><p style="font-weight: bold">GH¢ {{number_format($transaction->amount,2)}}</p></td>
        </tr>
        @if($transaction->narration)
        <tr>
            <td>Narration</td>
            <td>{{$transaction->narration}}</td>
        </tr>
        @endif
        @if($transaction->account_type_id)
        <tr>
            <td>Account Type</td>
            <td>{{$transaction->account_type->name}}</td>
        </tr>
        @endif

        <tr>
            <td>Bank</td>
            <td>{{$transaction->bank->name}}</td>
        </tr>

        <tr>
            <td>Branch</td>
            <td>{{$transaction->branch->name}}</td>
        </tr>
        @if($transaction->bank_account()->exists())
        <tr>
            <td>Bank Account</td>
            <td>{{$transaction->bank_account->account_number}}</td>
        </tr>
        @endif
        <tr>
            <td>Payment Mode</td>
            <td>
                @if($transaction->is_online == "NO")
                    {{"CHEQUE"}}
                @else
                    {{"ONLINE"}}
                @endif
            </td>
        </tr>
        </tbody>
    </table>
        <p style="display: none" id="branch_id">{{$transaction->branch_id}}</p>

    <form  method="POST" action="/admin/save_f_complete">
        <!-- Cheque No Field -->
        <div class="form-group col-sm-6" id="cheque_no_field">
            @if($transaction->is_online == 'NO')
            {!! Form::label('cheque_no', 'Cheque No:') !!}
            {!! Form::text('cheque_no', null, ['class' => 'form-control', 'required']) !!}
            @else
                {!! Form::label('cheque_no', 'Reference:') !!}
                {!! Form::text('cheque_no', null, ['class' => 'form-control', 'required']) !!}
            @endif

        </div>
        <p style="display: none; margin-left: 13px; color: #2489C5" id="latest"></p>
        <input type="hidden" name="id" id="id" value="{{$transaction->id}}">
        <input type="hidden" name="pv_id" id="pv_id" value="">
        <input type="hidden" name="transaction_pv" id="transaction_pv" value="">
        <input type="hidden" name="bank_account_id" value="{{$transaction->bank_account_id}}">
        <!-- Cheque Date Field -->
        @if($transaction->is_online == 'NO')
            <div class="form-group col-sm-6" id="date_field">
                {!! Form::label('date', 'Cheque Date:') !!}
                {!! Form::text('date', null, ['class' => 'form-control','id'=>'date']) !!}
            </div>
        @else
             <div class="form-group col-sm-6" id="date_field">
                {!! Form::label('date', 'Payment Date:') !!}
                {!! Form::text('date', null, ['class' => 'form-control','id'=>'date']) !!}
            </div>
        @endif

        <div class="form-group col-sm-6" id="date_field">
            {!! Form::label('pv', 'PV Format:') !!}
            {!! Form::select('pv', $pvs,  null, ['class' => 'form-control']) !!}

                <button style="display: inline" type="button" class="btn btn-success" id="generate_pv">Generate PV</button>

        </div>


        <p id="generated_pv" style="display: none;margin-left: 10px">GENERATED PV : <span id="pv_number" style="font-weight: boldp"></span> </p>


        <p id="bank_account_id" style="display: none">{{$transaction->bank_account_id}}</p>
        @csrf

        @push('scripts')
            <script type="text/javascript">
                $('#date').datetimepicker({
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

        <!-- Submit Field -->
        <div class="form-group col-sm-12" id="btns_field" style="display: none">
            {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
            <a href="{{ route('admin.transactions.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
        @if($errors->any())
            <h4 style="color: red;margin-left: 10px">{{$errors->first()}}</h4>
        @endif
    </div>




@endsection


@push('scripts')
    <script>

        function functionPrint() {
            // $('#nonPrintable').removeClass("noPrint")
            // $('#nonPrintable').addClass("noPrint")
            var prtContent = document.getElementById("modalBody");
            var WinPrint = window.open('', '', 'right=0,top=0,width=800,height=900,toolbar=0,scrollbars=0,status=0');
            WinPrint.document.write(prtContent.innerHTML);
            WinPrint.document.close();
            WinPrint.focus();
            WinPrint.print();
            WinPrint.close();
            // window.print();
        }

        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('#cheque_no').focus(function () {

                const bank_account_id = $('#bank_account_id').text()
                const id = $('#id').text();

                if(bank_account_id){
                    $.ajax({
                        type: "POST",
                        url: '/getLatestChequeNo',
                        data: {bank_account_id,id},
                        success : (response)=>{
                            if(response.hasOwnProperty('latest')){
                                if(response.latest != null){
                                    $('#latest').text(`Last entered cheque number is : ${response.latest}`)
                                    $('#latest').show()
                                }else{
                                    $('#latest').text(`No cheques exist for the account`)
                                    $('#latest').show()
                                }

                            }else{
                                console.log(response.error)
                                $('#latest').text(response.error)
                                $('#latest').show()
                            }
                        }
                    })
                }

            })

            $('#generate_pv').click(function(event){
                event.preventDefault()
                const pv = $('#pv option:selected').text()
                const id = $('#id').val()

                const branch_id = $('#branch_id').text()
                console.log(pv)
                console.log(branch_id)
                $.ajax({
                    type : "POST",
                    url : '/admin/generatePV',
                    data : {pv,branch_id,id},
                    success :(response)=>{
                       if(response.hasOwnProperty('success')){
                            const {pv, transaction_pv} = response.success
                             $("#pv_id").val(pv.id);
                             $("#transaction_pv").val(transaction_pv)
                             $("#code").text(transaction_pv)
                             $('#cheq_no').text($('#cheque_no').val())
                             $('#pv_number').text(transaction_pv)
                             $('#btns_field').show()
                             $('#PV_Modal').modal('show')

                       }
                    }
                })
            })


        })

        $('#PV_Modal').on('hidden.bs.modal', function (e) {
            $('#generate_pv').hide()

            $('#generated_pv').show()
        })
    </script>

@endpush
