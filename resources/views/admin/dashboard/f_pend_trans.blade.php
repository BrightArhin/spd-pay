@extends('layouts.app')

@section('content')

    <div class="approval">
        <div class="container">

            <div class="container table-information">
                @if(sizeof($transactions)>0 )
                    <h2 style=" margin-top :10px; align-self: flex-start">Transactions For Your Attention </h2>
                @else
                    <h2>You currently have no transactions to work on</h2>
                @endif
                <table class="table" style="margin-top: 10px">
                    <thead>
                    <tr>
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
                            @if($transaction->status == 'BANK_DETAILS_ADDED')
                                <tr>
                                    <td>{{\Carbon\Carbon::parse( $transaction->created_at)->isoFormat('MMMM, DD YYYY')}}</td>
                                    <td style="font-weight:bold;">{{$transaction->payee ? strtoupper($transaction->payee->name): ""}}</td>
                                    <td>GH¢ {{number_format($transaction->amount,2)}}</td>
                                    @if($transaction->narration)
                                        <td>{{$transaction->narration}}</td>
                                    @else
                                        <td></td>
                                    @endif
                                    <td>
                                        <a href={{route('admin.transactions.complete_transDetails',['id'=>$transaction->id] )}} class="link">
                                            <button class="btn btn-info">View</button>
                                        </a></td>
                                </tr>
                            @endif
                        @endforeach
                    @endif

                    </tbody>
                </table>

            </div>
        </div>
    </div>

@endsection
