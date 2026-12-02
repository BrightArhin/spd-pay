@component('mail::message')
# New Transaction

A new transaction has been created for your necessary action

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit site
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
