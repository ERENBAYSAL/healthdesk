@php
    $languages = [
        'tr' => ['🇹🇷', 'Türkçe'], 'en' => ['🇬🇧', 'English'], 'ru' => ['🇷🇺', 'Русский'], 'ar' => ['🇸🇦', 'العربية'],
        'fr' => ['🇫🇷', 'Français'], 'de' => ['🇩🇪', 'Deutsch'], 'es' => ['🇪🇸', 'Español'], 'it' => ['🇮🇹', 'Italiano'],
        'zh' => ['🇨🇳', '中文'], 'ja' => ['🇯🇵', '日本語'],
    ];
    $current = $languages[app()->getLocale()] ?? $languages['tr'];
@endphp

<header class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-slate-200/60">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2.5">
            <img src="{{ asset('images/logo.jpg') }}" alt="HealthDesk" class="h-9 w-9 object-cover rounded-xl shadow-sm">
            <span class="font-display font-extrabold tracking-tight text-navy-900 hidden sm:inline">HEALTHDESK</span>
        </a>

        <div class="flex items-center gap-2 sm:gap-3">
            <x-theme-toggle />
            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button @click="open = ! open" class="flex items-center gap-2 text-sm font-medium text-navy-900 border border-slate-200 px-3 sm:px-4 py-2 rounded-full bg-white shadow-sm hover:border-slate-300 transition-colors">
                    <span class="text-base">{{ $current[0] }}</span>
                    <span class="hidden sm:inline">{{ $current[1] }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                </button>
                <div x-show="open" x-cloak class="absolute end-0 mt-2 w-48 bg-white rounded-2xl shadow-lift border border-slate-200/70 overflow-hidden z-50 max-h-80 overflow-y-auto">
                    @foreach($languages as $code => [$flag, $name])
                        <a href="{{ route('locale.set', $code) }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">{{ $flag }} {{ $name }}</a>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('login') }}" class="hidden sm:inline text-sm font-semibold text-slate-600 hover:text-navy-900 px-2">{{ __('welcome.login') }}</a>
            <a href="{{ route('register') }}" class="hd-btn-primary !px-4 !py-2">{{ __('welcome.register') }}</a>
        </div>
    </div>
</header>
