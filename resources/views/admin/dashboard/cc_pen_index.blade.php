@extends('layouts.app')

@section('content')

    <div class="approval">
        <div class="container">

            <div class="container table-information">
                @if(sizeof($advices) > 0)
                    <h2 style=" margin-top :10px; align-self: flex-start">Advices Yet to be Approved</h2>
                @else
                    <h2>You currently have no advices to approve</h2>
                @endif
                <table class="table" style="margin-top: 10px">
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

            </div>
        </div>
    </div>

@endsection
