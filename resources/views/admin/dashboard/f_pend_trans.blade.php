@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Awaiting completion', 'subtitle' => 'Transactions with bank details added, waiting for the front desk.'])
        @include('flash::message')
        @include('layouts.metrics')

        <section class="spd-table-card" data-spd-list>
            <div class="spd-table-toolbar spd-table-toolbar--search">
                @include('layouts.list_search', ['placeholder' => 'Search payee, amount, narration…'])
            </div>
            <div id="completion_list" data-spd-list-body data-spd-refresh="completion-list">
                @if($transactions->count())
                    <table class="table spd-queue-table">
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
                        @foreach($transactions as $transaction)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($transaction->created_at)->isoFormat('MMMM, DD YYYY') }}</td>
                                <td style="font-weight:bold;">{{ $transaction->payee ? strtoupper($transaction->payee->name) : '' }}</td>
                                <td>GH¢ {{ number_format($transaction->amount, 2) }}</td>
                                <td>{{ $transaction->narration }}</td>
                                <td>
                                    <a href="{{ route('admin.transactions.complete_transDetails', ['id' => $transaction->id]) }}" class="link">
                                        <button class="btn btn-info">View</button>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @elseif($term !== '')
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">search_off</i>No transactions match “{{ $term }}”.</p>
                @else
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No transactions are waiting for you.</p>
                @endif
                {{ $transactions->links('layouts.pagination') }}
            </div>
        </section>
    </div>

@endsection