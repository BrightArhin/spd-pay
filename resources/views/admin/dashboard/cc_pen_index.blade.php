@extends('layouts.app')

@section('content')

    <div class="spd-page">
        @include('layouts.page_header', ['title' => 'Chief Cashier sign-off', 'subtitle' => 'Bank advice waiting for the Chief Cashier\'s signature.'])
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
                            @if($advice->status == 'PENDING')
                                <tr>
                                    <td>{{\Carbon\Carbon::parse( $advice->created_at)->isoFormat('MMMM, DD YYYY')}}</td>
                                    <td>
                                        @if($advice->is_online == "NO")
                                            {{"CHEQUE"}}
                                        @else
                                            {{"ONLINE"}}
                                        @endif
                                    </td>
                                    <td><a href={{route('admin.genPenCCAdviceForApproval.show',['id'=>$advice->id] )}} class="link"><button class="btn btn-info">View</button></a></td>
                                </tr>
                            @endif
                        @endforeach
                    @endif

                    </tbody>
                </table>
            @if(count($advices) === 0)
                <p class="spd-empty"><i class="material-icons" aria-hidden="true">inbox</i>No bank advice is waiting for your signature.</p>
            @endif
        </section>
    </div>

@endsection
