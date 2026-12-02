@component('mail::message')
# Bank Advice Approval Request

You have a new bank advice needed for your necessary action.

@component('mail::button', ['url' => 'http://advice.cocobod.net'])
Visit Site To Approve
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
