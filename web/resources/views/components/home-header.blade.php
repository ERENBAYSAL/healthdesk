@php
    // Girisi yapan hasta dogrudan randevuya, misafir once giris sayfasina gider.
    $bookUrl = auth()->guest() || auth()->user()->role === 'patient' ? route('appointments.book') : route('dashboard');
@endphp

<header class="hm-top">
    <a href="/"><b>HealthDesk</b></a>
    <nav>
        <a href="/#bolumler">{{ __('welcome.nav_departments') }}</a>
        <a href="/#doktorlar">{{ __('welcome.nav_doctors') }}</a>
        <a href="/#rehber">{{ __('welcome.nav_guide') }}</a>
        <a href="/#kurumsal">{{ __('welcome.nav_about') }}</a>
    </nav>
    <div class="hm-tools">
        <x-language-menu />
        <x-theme-toggle />
        @auth
            <a href="{{ route('dashboard') }}" class="hm-book">{{ __('welcome.open_panel') }}</a>
        @else
            <a href="{{ route('login') }}" class="hm-login">{{ __('welcome.login') }}</a>
            <a href="{{ $bookUrl }}" class="hm-book">{{ __('welcome.book') }}</a>
        @endauth
    </div>
</header>
