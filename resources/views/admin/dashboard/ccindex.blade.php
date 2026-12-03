@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Ready to send', 'subtitle' => 'Fully signed bank advice, ready to send to the bank.'])
        @include('layouts.metrics')

        <section class="spd-table-card" data-spd-list>
            <div class="spd-table-toolbar spd-table-toolbar--search">
                @include('layouts.list_search', ['placeholder' => 'Search reference, bank, date or cheque/online…'])
            </div>
            <div id="advice_queue" data-spd-list-body data-spd-refresh="advice-queue">
                @if($advices->count())
                    <table class="table spd-queue-table">
                        <thead>
                        <tr>
                            <th>Advice</th>
                            <th>Reference</th>
                            <th>Bank</th>
                            <th>Payment mode</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($advices as $advice)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($advice->created_at)->isoFormat('MMMM, DD YYYY') }}</td>
                                <td>{{ $advice->reference }}</td>
                                <td>{{ collect([optional($advice->bank)->name, optional($advice->bank_account)->account_number])->filter()->implode(' · ') }}</td>
                                <td>{{ $advice->is_online == 'NO' ? 'CHEQUE' : 'ONLINE' }}</td>
                                <td><a href="{{ route('admin.genCCAdviceForApproval.show', ['id' => $advice->id]) }}" class="link"><button class="btn btn-info">View</button></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @elseif($term !== '')
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">search_off</i>No bank advice matches “{{ $term }}”.</p>
                @else
                    <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No signed bank advice is waiting to be sent.</p>
                @endif
                {{ $advices->links('layouts.pagination') }}
            </div>
        </section>
    </div>

@endsection