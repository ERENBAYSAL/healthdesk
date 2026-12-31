@component('mail::message')
{{ __('mail.greeting', ['name' => $patientName]) }}

{{ __('waitlist.notification_body', ['doctor' => $doctorName, 'date' => $date, 'time' => $time]) }}

@component('mail::button', ['url' => route('dashboard')])
{{ __('mail.waitlist_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
