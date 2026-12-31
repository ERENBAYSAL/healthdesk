@php
    $icon = fn (string $path, int $size = 26) => new \Illuminate\Support\HtmlString('<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $path . '"/></svg>');
    $counts = ['doctors' => $doctorCount, 'departments' => $specialties->count()];
    $hours = str_replace(':', '.', config('clinic.start_time')) . ' - ' . str_replace(':', '.', config('clinic.end_time'));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo title="HealthDesk" :description="__('seo.home')" />
    @vite(['resources/css/app.css', 'resources/css/home.css', 'resources/js/app.js'])
</head>
<body class="hm antialiased">
<main>
    <section class="hm-hero" id="giris">
        <x-home-header />
        <div class="hm-copy">
            <h1><span>{{ __('welcome.hero_title_1') }}</span> <span>{{ __('welcome.hero_title_2') }}</span></h1>
            <p>{{ __('welcome.hero_desc', $counts) }}</p>
        </div>
        <div class="hm-team" aria-hidden="true"><div>
            <img src="{{ asset('images/home/doctor-11.webp') }}" alt="" class="hm-d1">
            <img src="{{ asset('images/home/doctor-13.webp') }}" alt="" class="hm-d2">
            <img src="{{ asset('images/home/doctor-23.webp') }}" alt="" class="hm-d3">
        </div></div>
    </section>

    <section class="hm-find" aria-label="{{ __('welcome.find_title') }}">
        <div>
            <h2>{{ __('welcome.find_title') }}</h2>
            <form method="GET" action="{{ route('doctors.index') }}" role="search">
                {{ $icon('M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-4-4') }}
                <input type="search" name="search" placeholder="{{ __('welcome.find_placeholder') }}" aria-label="{{ __('welcome.find_placeholder') }}" autocomplete="off">
                <button>{{ __('welcome.find_button') }}</button>
            </form>
            <div class="hm-chips">
                @foreach($specialties->take(7) as $row)<a href="{{ route('doctors.index', ['specialty' => $row->specialty]) }}">{{ __('specialties.' . $row->specialty) }}</a>@endforeach
            </div>
        </div>
        <ul class="hm-info">
            <li><i>{{ $icon('M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z') }}</i><span><b>{{ __('welcome.hours_days') }} <bdi>{{ $hours }}</bdi></b><span>{{ __('welcome.hours_title') }}</span></span></li>
            <li><i>{{ $icon('M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1Z') }}</i><span><b>112</b><span>{{ __('welcome.emergency_desc') }}</span></span></li>
            <li><i>{{ $icon('M12 20s-7.5-4.6-7.5-10A4.300 4.300 0 0 1 12 7.300 4.300 4.300 0 0 1 19.500 10c0 5.400-7.500 10-7.500 10Z') }}</i><span><b>{{ __('welcome.counts', $counts) }}</b><span>{{ __('welcome.counts_desc') }}</span></span></li>
        </ul>
    </section>

    @if($featured->isNotEmpty())
        <section id="doktorlar">
            <div class="hm-head">
                <h2 class="hm-title">{{ __('welcome.team_title') }}</h2>
                <p>{{ __('welcome.team_desc') }}<br><a href="{{ route('doctors.index') }}">{{ __('welcome.view_doctors') }}</a></p>
            </div>
            <div class="hm-doctors">
                @foreach($featured as $doctor)
                    <a href="{{ route('doctors.index', ['search' => $doctor->user->name]) }}" class="group">
                        <x-doctor-portrait :doctor="$doctor" :index="$loop->index" />
                        <span>{{ $doctor->user->name }}<small>{{ __('specialties.' . $doctor->specialty) }}</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section id="bolumler">
        <div class="hm-head">
            <h2 class="hm-title hm-lines">{{ \Illuminate\Support\Str::replaceFirst(', ', ",\n", __('welcome.departments_title', ['count' => $specialties->count()])) }}</h2>
            <p>{{ __('welcome.departments_desc') }}</p>
        </div>
        <div class="hm-departments">
            @foreach($specialties as $row)
                <a href="{{ route('doctors.index', ['specialty' => $row->specialty]) }}">
                    <span>{{ __('specialties.' . $row->specialty) }}</span><small>{{ __('booking.doctors_count', ['count' => $row->doctor_count]) }}</small>
                    @if($image = \App\Support\Illustrations::specialty($row->specialty))<img src="{{ $image }}" alt="" loading="lazy">@endif
                </a>
            @endforeach
        </div>
    </section>

    <section id="rehber">
        <div class="hm-head"><h2 class="hm-title">{{ __('welcome.nav_guide') }}</h2></div>
        <div class="hm-guide">
            @foreach(range(1, 5) as $i)
                <details><summary>{{ __('welcome.faq_q' . $i) }}{{ $icon('M12 5v14M5 12h14') }}</summary><p>{{ __('welcome.faq_a' . $i) }}</p></details>
            @endforeach
        </div>
    </section>
</main>

<footer class="hm-about" id="kurumsal">
    <div>
        @foreach([1, 2, 3] as $i)<section><h3>{{ __("welcome.about{$i}_title") }}</h3><p>{{ __("welcome.about{$i}_desc") }}</p></section>@endforeach
    </div>
    <x-home-footer />
</footer>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    // Fare hareketiyle doktorlar hafifce kayar; dokunmatik ekranda ve hareket azaltilmissa calismaz.
    (function () {
        var hero = document.getElementById('giris');
        if (!window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) { return; }
        hero.addEventListener('pointermove', function (event) {
            var box = hero.getBoundingClientRect();
            hero.style.setProperty('--mx', ((event.clientX - box.left) / box.width - 0.5).toFixed(3));
            hero.style.setProperty('--my', ((event.clientY - box.top) / box.height - 0.5).toFixed(3));
        });
        hero.addEventListener('pointerleave', function () { hero.style.setProperty('--mx', 0); hero.style.setProperty('--my', 0); });
    })();
</script>
</body>
</html>
