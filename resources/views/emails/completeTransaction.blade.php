@component('mail::message')
# Transaction Alert

You have a new Transaction for Your necessary Action.

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit Site
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
