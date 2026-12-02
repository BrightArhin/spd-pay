@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Ready to send', 'subtitle' => 'Fully signed bank advice, ready to send to the bank.'])
        @include('layouts.metrics')

        <section class="spd-table-card">
            <table class="table spd-queue-table" data-spd-search="Search date or payment mode…">
                    <thead>
                    <tr>
                        <th>Advice</th>
                        <th>Payment Mode</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if($advices)
                        @foreach($advices as $advice)
                            @if($advice->status == 'FINANCE_SIGNED')
                                <tr>
                                    <td>{{\Carbon\Carbon::parse( $advice->created_at)->isoFormat('MMMM, DD YYYY')}}</td>
                                    <td>
                                        @if($advice->is_online == "NO")
                                            {{"CHEQUE"}}
                                        @else
                                            {{"ONLINE"}}
                                        @endif
                                    </td>
                                    <td><a href={{route('admin.genCCAdviceForApproval.show',['id'=>$advice->id] )}} class="link"><button class="btn btn-info">View</button></a></td>
                                </tr>
                            @endif
                        @endforeach
                    @endif

                    </tbody>
                </table>
            @if(count($advices) === 0)
                <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No signed bank advice is waiting to be sent.</p>
            @endif
        </section>
    </div>

@endsection
