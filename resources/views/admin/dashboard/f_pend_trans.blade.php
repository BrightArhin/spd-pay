@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Awaiting completion', 'subtitle' => 'Transactions with bank details added, waiting for the front desk.'])
        @include('layouts.metrics')

        <section class="spd-table-card">
            <table class="table spd-queue-table" data-spd-search="Search payee, amount, narration…">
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
            @if(count($transactions) === 0)
                <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No transactions are waiting for you.</p>
            @endif
        </section>
    </div>

@endsection
