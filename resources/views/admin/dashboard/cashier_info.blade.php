@extends('layouts.app')


@section('content')
    <div class="container advice-report bank-form">
        <h3>{{$transaction->narration}}</span></h3>
    <table class="table table-striped">
        <tbody>
        <tr>
            <td>Voucher Received Date</td>
            <td>{{$transaction->v_date}}</td>
        </tr>
        <tr>
            <td>Payee</td>
            <td style="font-weight:bold;">{{$transaction->payee ? strtoupper($transaction->payee->name) :'Unallocated'}}</td>
        </tr>
        <tr>
            <td>Amount</td>
            <td><p style="font-weight: bold;">GH¢ {{number_format($transaction->amount,2)}}</p></td>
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
        @if($transaction->account_sub_id)
        <tr>
            <td>Type Subcategory</td>
            <td>{{$transaction->account_sub->name}}</td>
        </tr>
        @endif
        </tbody>
    </table>

    <form  method="POST" action="save_cashier_info">
        <div class="form-group col-sm-6" id="bank_field">
            {!! Form::label('bank_id', 'Bank :') !!}
            {!! Form::select('bank_id', $banks, '',  ['class' => 'form-control', 'placeholder'=>'Please Select ...', 'required']) !!}
        </div>
        <div class="form-group col-sm-6" id="bank_account_field">
            {!! Form::label('branch_id', 'Branch:') !!}
            <select name="branch_id" id="branch_id" class="form-control" required ></select>
        </div>

        <input type="hidden" name="id" value="{{$transaction->id}}">
         @csrf
        <div class="form-group col-sm-6" id="bank_account_field">
            {!! Form::label('bank_account_id', 'Bank Account:') !!}
            <select name="bank_account_id" id="bank_code" class="form-control" required ></select>
        </div>

        <div class="form-group col-sm-6" id="question_field" style="margin-left: 20px">
            <input type="checkbox" name="is_online" id="is_online" class="form-check-input">
            <label for="is_online" class="form-check-label" style="color: #2489C5">Online Payment?</label>
        </div>
        <!-- Submit Field -->
        <div class="form-group col-sm-12" id="btns_field">
            {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
            <a href="{{ route('admin.transactions.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    </div>


@endsection


@push('scripts')
    <script>
        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('#bank_id').change(function(){
                $('#branch_id').html('')
                const bank_id = $('#bank_id').val()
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
                           // branches.forEach(branch => {
                               // $('#branch_id').append($('<option>', {
                                 //   value: branch.id,
                               //     text: branch.name
                             //   }))
                           // })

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
                let branch_id = $('#branch_id').val()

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


        })
    </script>

@endpush
