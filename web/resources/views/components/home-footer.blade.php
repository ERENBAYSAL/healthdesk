<nav {{ $attributes->merge(['class' => 'hm-foot']) }}>
    <span>© {{ date('Y') }} HealthDesk</span>
    <a href="{{ route('legal.privacy') }}">{{ __('legal.privacy_title') }}</a>
    <a href="{{ route('legal.terms') }}">{{ __('legal.terms_title') }}</a>
    @guest<a href="{{ route('login') }}">{{ __('welcome.login') }}</a><a href="{{ route('register') }}">{{ __('welcome.register') }}</a>@endguest
</nav>
