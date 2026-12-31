@component('mail::message')
{{ __('mail.greeting', ['name' => $name]) }}

{{ __('mail.welcome_body') }}

@component('mail::button', ['url' => route('dashboard')])
{{ __('mail.welcome_button') }}
@endcomponent

{{ __('mail.footer_note') }}

{{ __('mail.salutation') }}
@endcomponent
