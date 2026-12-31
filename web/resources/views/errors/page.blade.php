@php
    // Kayit bulma (route model binding) hatasinda dil ara katmani henuz calismamis olabilir: oturumdaki dili uygula.
    $sessionLocale = session('locale');
    if (is_string($sessionLocale) && in_array($sessionLocale, ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'], true)) {
        app()->setLocale($sessionLocale);
    }
    $locale = app()->getLocale();
    $illustration = \App\Support\Illustrations::url($image);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :title="$code . ' · HealthDesk'" :noindex="true" />
    @vite(['resources/css/app.css', 'resources/css/home.css'])
</head>
<body class="hm antialiased">
    <main class="flex min-h-screen !max-w-none !p-2 lg:!p-4"><div class="hm-hero flex w-full !min-h-0 items-center justify-center px-5 py-12">
        <div class="w-full max-w-md text-center">
            <a href="{{ url('/') }}" class="mb-8 inline-block">
                <span class="text-3xl font-extrabold tracking-[-0.045em]">HealthDesk</span>
            </a>

            <div class="rounded-[32px] bg-white px-8 py-10 text-navy-900 shadow-lift">
                @if($illustration)
                    <img src="{{ $illustration }}" alt="" class="mx-auto w-44 aspect-[3/4] object-cover rounded-2xl mb-6">
                @endif

                <p class="hd-eyebrow">{{ $code }}</p>
                <h1 class="mt-2 text-2xl font-extrabold text-navy-900">{{ __('errors.title_' . $code) }}</h1>
                <p class="mt-3 text-sm text-slate-600 leading-relaxed">{{ __('errors.desc_' . $code) }}</p>

                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="{{ url('/') }}" class="hd-btn-primary">{{ __('errors.home') }}</a>
                    <a href="{{ url('/') }}" data-go-back class="hd-btn-secondary">{{ __('errors.back') }}</a>
                </div>
            </div>
        </div></div>
    </main>
</body>
</html>