@component('mail::message')
# Transation Edit Alert

The chief Cashier has made an edit to the following transaction

Transaction Narration : {{$transaction->narration}}

Kindly cheque your pending transactions to complete the transaction

@component('mail::button', ['url' => ''])
Button Text
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
