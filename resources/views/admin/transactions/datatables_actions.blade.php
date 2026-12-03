{!! Form::open(['route' => ['admin.transactions.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.transactions.show', $id) }}" class='btn btn-ghost-success'>
        <i class="fa fa-eye"></i>
    </a>
   <p id='trans_id' style="display: none">{{$id}}</p>
   @csrf
    @if(\Illuminate\Support\Facades\Auth::user())

        @if($status == 'PENDING' || $status == 'BANK_DETAILS_ADDED' || $status == 'READY_FOR_ADVICE' )
            <a href="{{ route('admin.transactions.edit', $id) }}" data-spd-modal="Edit transaction" class='btn btn-ghost-info'>
                <i class="fa fa-edit"></i>
            </a>
        @endif
    @endif
    @if(\Illuminate\Support\Facades\Auth::user()->role->name=="Admin")
        {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'onclick' => "return confirm('Are you sure?')"
    ]) !!}
    @endif

@if(in_array($status, \App\Http\Controllers\Admin\TransactionController::EDITABLE_STATUSES, true) && \Illuminate\Support\Facades\Auth::user()->role->name === 'Front Desk Cashier')
    <button type="button" class="cross" id="{{$id}}" title="Cancel this payment" aria-label="Cancel this payment">&#10060;</button>
    @endif
</div>
{!! Form::close() !!}




 <script>
        $(document).ready(function(){

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                }
            })

            $('[id="{{$id}}"]').click(function(){
                console.log('I have been fired')
                alertify.confirm(
                    'Attention!!',
                    'Cancelling the transaction  is irreversible. Would you like to Proceed?',
                    function () {
                        const id = {{$id}}
                        $.ajax({
                            type: 'POST',
                            url : '/admin/transactions/cancel',
                            data : {id},
                            success: ()=>{
                                window.location.reload()
                                alertify.success('Transaction cancelled successfully')

                            },
                            error: (xhr)=>{
                                alertify.error((xhr.responseJSON && xhr.responseJSON.error) || 'The payment could not be cancelled.')
                            }
                        })


                    } ,
                    function () {
                        alertify.error('Error cancelling Transaction')
                    }

                )
            })
        })
    </script>
