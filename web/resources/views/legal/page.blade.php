<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :title="'HealthDesk — ' . __('legal.' . $type . '_title')" :description="__('seo.' . $type)" />
    @vite(['resources/css/app.css', 'resources/css/home.css', 'resources/js/app.js'])
</head>
<body class="hm antialiased">
<main>
    <section class="hm-hero hm-band hm-band--legal">
        <x-home-header />
        <h1>{{ __('legal.' . $type . '_title') }}</h1>
        <p>{{ __('legal.last_updated') }}: {{ __('legal.last_updated_date') }}</p>
    </section>

    <div class="hm-text">
        <p>{{ __('legal.' . $type . '_intro') }}</p>
        @foreach(__('legal.' . $type . '_sections') as $section)
            <article>
                <h2>{{ $section['title'] }}</h2>
                <p>{{ $section['body'] }}</p>
            </article>
        @endforeach
        <a href="/" class="hd-btn-secondary mt-12">{{ __('legal.back_home') }}</a>
    </div>
</main>
<footer class="hm-about hm-slim"><x-home-footer /></footer>
</body>
</html>
