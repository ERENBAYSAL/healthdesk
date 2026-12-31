<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-seo :title="config('app.name', 'HealthDesk')" :noindex="true" />

        @vite(['resources/css/app.css', 'resources/css/home.css', 'resources/js/app.js'])
    </head>
    <body class="hm antialiased">
        <div class="flex min-h-screen flex-col gap-4 p-2 lg:flex-row lg:p-4">
            {{-- Ana sayfadaki mavi alan ve uc doktor --}}
            <div class="hm-hero hm-side hidden lg:flex lg:w-[54%]">
                <a href="/" class="relative z-10 block p-10 pb-4 text-[1.65rem] font-extrabold tracking-[-0.045em]">HealthDesk</a>
                <div class="relative z-10 px-10 pt-4">
                    <h2 class="max-w-[11ch] leading-none tracking-[-0.055em]">{{ __('auth.side_panel_title') }}</h2>
                    <p class="mt-5 max-w-md text-lg text-[#dcebff]">{{ __('auth.side_panel_desc') }}</p>
                </div>
                <div class="hm-team" aria-hidden="true"><div>
                    @foreach([11 => 'hm-d1', 13 => 'hm-d2', 23 => 'hm-d3'] as $id => $class)<img src="{{ asset("images/home/doctor-{$id}.webp") }}" alt="" class="{{ $class }}">@endforeach
                </div></div>
            </div>

            <div class="flex flex-1 flex-col">
                <div class="flex items-center justify-between gap-3 px-3 py-3">
                    <a href="/" class="text-2xl font-extrabold tracking-[-0.045em] lg:hidden">HealthDesk</a>
                    <div class="ms-auto flex items-center gap-2">
                        <x-language-menu />
                        <x-theme-toggle />
                    </div>
                </div>
                <div class="flex flex-1 items-center justify-center px-3 pb-10 pt-4">
                    <div class="w-full max-w-md">{{ $slot }}</div>
                </div>
            </div>
        </div>
    </body>
</html>
