@props(['title', 'description' => null, 'noindex' => false, 'image' => null])

<title>{{ $title }}</title>
<link rel="icon" href="{{ asset('favicon.ico') }}">
<meta name="theme-color" content="#08298c">
<meta name="color-scheme" content="light dark">
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    // Tema, sayfa cizilmeden once uygulanir; boylece koyu temada beyaz parlama olmaz.
    (function () {
        var root = document.documentElement;
        var system = window.matchMedia('(prefers-color-scheme: dark)');
        var saved = function () { try { return localStorage.getItem('hd-theme'); } catch (e) { return null; } };
        var apply = function (dark) { root.classList.toggle('dark', dark); root.style.colorScheme = dark ? 'dark' : 'light'; };
        var refresh = function () { var theme = saved(); apply(theme ? theme === 'dark' : system.matches); };

        refresh();
        system.addEventListener('change', refresh);
        window.addEventListener('storage', refresh);
        var toggle = function () {
            var dark = !root.classList.contains('dark');
            try { localStorage.setItem('hd-theme', dark ? 'dark' : 'light'); } catch (e) {}
            apply(dark);
        };

        // Satir ici onclick yerine ortak dinleyici: icerik guvenlik kurali satir ici olaylari calistirmaz.
        document.addEventListener('click', function (event) {
            if (!event.target.closest) { return; }
            if (event.target.closest('[data-theme-toggle]')) { toggle(); }
            if (event.target.closest('[data-go-back]')) { event.preventDefault(); window.history.back(); }
        });
        document.addEventListener('change', function (event) {
            if (event.target.matches && event.target.matches('[data-auto-submit]')) { event.target.form.submit(); }
        });
    })();
</script>
@if($noindex)
<meta name="robots" content="noindex, nofollow">
@else
@php
    $ogLocales = [
        'tr' => 'tr_TR', 'en' => 'en_US', 'ru' => 'ru_RU', 'ar' => 'ar_SA', 'fr' => 'fr_FR',
        'de' => 'de_DE', 'es' => 'es_ES', 'it' => 'it_IT', 'zh' => 'zh_CN', 'ja' => 'ja_JP',
    ];
    $siteName = config('app.name', 'HealthDesk');
    $pageUrl = url()->current();
    $shareImage = asset($image ?? 'images/hero.jpg');
@endphp
@if($description)
<meta name="description" content="{{ $description }}">
@endif
<link rel="canonical" href="{{ $pageUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
@if($description)
<meta property="og:description" content="{{ $description }}">
@endif
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:locale" content="{{ $ogLocales[app()->getLocale()] ?? 'tr_TR' }}">
<meta property="og:image" content="{{ $shareImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
@if($description)
<meta name="twitter:description" content="{{ $description }}">
@endif
<meta name="twitter:image" content="{{ $shareImage }}">
@endif
