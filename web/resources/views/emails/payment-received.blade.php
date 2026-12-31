@component('mail::message')
{{ __('mail.greeting', ['name' => $patientName]) }}

{{ __('mail.payment_received_body', ['doctor' => $doctorName, 'amount' => $amount, 'card' => $cardLastFour, 'date' => $paidAt]) }}

@component('mail::button', ['url' => route('patient.visits')])
{{ __('mail.payment_received_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
