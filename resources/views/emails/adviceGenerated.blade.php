@component('mail::message')
# New Advice Alert

A new advice has been generated for your approval

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit Site
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
