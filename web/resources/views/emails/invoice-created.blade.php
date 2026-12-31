@component('mail::message')
{{ __('mail.greeting', ['name' => $patientName]) }}

{{ __('mail.invoice_created_body', ['doctor' => $doctorName, 'amount' => $amount, 'payable' => $payableAmount]) }}

@component('mail::button', ['url' => route('patient.visits')])
{{ __('mail.invoice_created_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
