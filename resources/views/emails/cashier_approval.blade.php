@component('mail::message')
# Director Approval Complete

Kindly send Advice to Bank and SMS's to Payees

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit Site
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
