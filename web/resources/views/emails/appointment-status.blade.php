@component('mail::message')
{{ __('mail.greeting', ['name' => $patientName]) }}

{{ __('mail.appointment_body', ['doctor' => $doctorName, 'date' => $date, 'time' => $time, 'status' => $statusLabel]) }}

@component('mail::button', ['url' => route('dashboard')])
{{ __('mail.appointment_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
