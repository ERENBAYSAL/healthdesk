@php
    $languages = [
        'tr' => ['🇹🇷', 'Türkçe'], 'en' => ['🇬🇧', 'English'], 'ru' => ['🇷🇺', 'Русский'], 'ar' => ['🇸🇦', 'العربية'],
        'fr' => ['🇫🇷', 'Français'], 'de' => ['🇩🇪', 'Deutsch'], 'es' => ['🇪🇸', 'Español'], 'it' => ['🇮🇹', 'Italiano'],
        'zh' => ['🇨🇳', '中文'], 'ja' => ['🇯🇵', '日本語'],
    ];
    $current = $languages[app()->getLocale()] ?? $languages['tr'];
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button type="button" @click="open = ! open" title="{{ __('ui.language') }}" aria-label="{{ __('ui.language') }}: {{ $current[1] }}" class="flex h-10 items-center gap-2 rounded-full border border-slate-200 bg-white px-3 text-sm font-medium text-navy-900 shadow-sm transition-colors hover:border-slate-300">
        <span class="text-base leading-none">{{ $current[0] }}</span>
        <span class="hidden xl:inline">{{ $current[1] }}</span>
    </button>
    <div x-show="open" x-cloak style="display:none;" class="absolute right-0 z-50 mt-2 max-h-80 w-48 overflow-y-auto rounded-2xl border border-slate-200/70 bg-white py-1 shadow-lift">
        @foreach($languages as $code => [$flag, $name])
            <a href="{{ route('locale.set', $code) }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">{{ $flag }} {{ $name }}</a>
        @endforeach
    </div>
</div>
