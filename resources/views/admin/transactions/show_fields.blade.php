<table class="table table-borderless">
    <tbody>
    <tr>
        <td class="table-label">Payee</td>
        <td>{{$transaction->payee->name}}</td>
    </tr>
    @if($transaction->bank()->exists())
        <tr>
            <td class="table-label">Bank</td>
            <td>{{$transaction->bank->name}}</td>
        </tr>

        <tr>
            <td class="table-label">Cheque Number</td>
            <td>{{$transaction->cheque_no}}</td>
        </tr>
    @endif

    <tr>
        <td class="table-label">Amount</td>
        <td>{{number_format( $transaction->amount,2)}}</td>
    </tr>

    @if($transaction->account_type()->exists())
        <tr>
            <td class="table-label">Account Type</td>
            <td>{{$transaction->account_type->name}}</td>
        </tr>
    @endif
    <tr>
        <td class="table-label">Narration</td>
        <td>{{$transaction->narration}}</td>
    </tr>
     @if($cheque_recieval)
     <tr>
        <td class="table-label">Cheque Received By</td>
        <td>{{$cheque_recieval->recipient_name}}</td>
    </tr>

    <tr>
        <td class="table-label">Cheque Received Date</td>
        <td>{{$cheque_recieval->date_received}}</td>
    </tr>
    @endif

    <tr>
        <td class="table-label">Date</td>
        <td>{{ Illuminate\Support\Carbon::parse( $transaction->date)->isoFormat('DD-MMMM-YYYY')}}</td>
    </tr>

    <tr>
        <td class="table-label">Recorded By</td>
        <td>{{$transaction->user->name}}</td>
    </tr>
    @if($transaction->file_path != null)
    <tr>
        <td class="table-label">Receipt</td>
        <td>
            @if($file_parts[1] == 'pdf')
                <embed src="{{asset('storage/uploads/'.$transaction->file_path)}}" width="800px" height="800px" />
            @else
                <img src="{{asset('storage/uploads/'.$transaction->file_path)}}" width="200" height="200" alt="">
            @endif
        </td>
    </tr>
    @endif
    </tbody>
</table>
