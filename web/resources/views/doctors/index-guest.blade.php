<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :title="'HealthDesk — ' . __('doctors.title')" :description="__('seo.doctors')" />
    @vite(['resources/css/app.css', 'resources/css/home.css', 'resources/js/app.js'])
</head>
<body class="hm antialiased">
<main>
    <section class="hm-hero hm-band">
        <x-home-header />
        <h1>{{ __('doctors.title') }}</h1>
        <p>{{ __('welcome.team_desc') }}</p>
    </section>

    <form method="GET" class="hm-bar" role="search">
        <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('doctors.search_placeholder') }}" aria-label="{{ __('doctors.search_placeholder') }}">
        <select name="specialty" data-auto-submit aria-label="{{ __('doctors.all_specialties') }}">
            <option value="">{{ __('doctors.all_specialties') }}</option>
            @foreach($specialties as $specialty)
                <option value="{{ $specialty }}" @selected(request('specialty') === $specialty)>{{ __('specialties.' . $specialty) }}</option>
            @endforeach
        </select>
        <button>{{ __('doctors.search_button') }}</button>
    </form>

    <section class="hm-list">
        @if($doctors->isEmpty())
            @include('doctors._empty')
        @else
            <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
                @foreach($doctors as $doctor)
                    <x-doctor-card :doctor="$doctor" :book-route="route('register')" />
                @endforeach
            </div>
        @endif
    </section>
</main>
<footer class="hm-about hm-slim"><x-home-footer /></footer>
</body>
</html>
