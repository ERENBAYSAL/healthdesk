@component('mail::message')
{{ __('mail.greeting', ['name' => $patientName]) }}

{{ __('mail.reminder_body', ['doctor' => $doctorName, 'date' => $date, 'time' => $time]) }}

@component('mail::button', ['url' => route('dashboard')])
{{ __('mail.reminder_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
