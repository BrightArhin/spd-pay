@component('mail::message')
    # Transaction Edit Alert

    The chief Cashier has made an edit to the following transaction

    Transaction Narration : {{$transaction->narration}}
    Transaction Date : {{\Carbon\Carbon::parse( $transaction->created_at)->isoFormat('MMMM, DD YYYY')}}

    Kindly cheque your pending transactions to complete the transaction

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit Site
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
