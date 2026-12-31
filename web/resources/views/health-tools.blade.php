@php
    $number = fn (float $value) => number_format($value, 1, '.', '');
    $fields = [
        ['age', 'health.age', 1, 110, 1, 35],
        ['height', 'health.height', 50, 250, 1, 170],
        ['weight', 'health.weight', 3, 400, 0.5, 70],
    ];
    // Surgu en sik kullanilan araligi gosterir; kutuya daha genis deger yazilabilir.
    $slider = ['age' => [18, 90], 'height' => [140, 210], 'weight' => [35, 160]];
    $state = ['sex' => $values['sex'] ?? 'female', 'activity' => $values['activity'] ?? 'light'];
    foreach ($fields as [$name, , , , , $default]) {
        $state[$name] = $values[$name] ?? $default;
    }
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('health.title') }}</h2>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-5" x-data="healthTools(@js($state))">
        <form x-ref="form" method="GET" action="{{ route('health-tools') }}" class="hd-card flex flex-col gap-6 p-5 sm:p-7 xl:col-span-2" @input="update()" @submit.prevent="load()">
            <fieldset>
                <legend class="hd-label">{{ __('health.sex') }}</legend>
                <div class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
                    @foreach(['female', 'male'] as $sex)
                        <label class="cursor-pointer rounded-xl py-2.5 text-center text-sm font-semibold transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-500" :class="sex === '{{ $sex }}' ? 'bg-white text-navy-900 shadow-sm' : 'text-slate-500'">
                            <input type="radio" name="sex" value="{{ $sex }}" x-model="sex" class="sr-only" @checked($state['sex'] === $sex)>{{ __('health.' . $sex) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            @foreach($fields as [$name, $labelKey, $min, $max, $step])
                <div>
                    <div class="flex items-center justify-between gap-4">
                        <label for="{{ $name }}" class="hd-label !mb-0">{{ __($labelKey) }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="number" inputmode="decimal" min="{{ $min }}" max="{{ $max }}" step="{{ $name === 'age' ? 1 : 'any' }}" value="{{ $state[$name] }}" x-model="{{ $name }}" class="hd-input !w-24 text-center font-display text-lg font-extrabold" required>
                    </div>
                    <input type="range" min="{{ $slider[$name][0] }}" max="{{ $slider[$name][1] }}" step="{{ $step }}" x-model="{{ $name }}" class="hd-range mt-3" aria-label="{{ __($labelKey) }}"
                           :style="`--fill: ${Math.min(100, Math.max(0, ({{ $name }} - {{ $slider[$name][0] }}) / {{ $slider[$name][1] - $slider[$name][0] }} * 100))}%`">
                    <x-input-error :messages="$errors->get($name)" class="mt-2" />
                </div>
            @endforeach

            <fieldset>
                <legend class="hd-label">{{ __('health.activity') }}</legend>
                <div class="space-y-1.5">
                    @foreach(array_keys(\App\Support\HealthCalculator::ACTIVITY) as $i => $level)
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl border px-3 py-2.5 text-sm transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-500" :class="activity === '{{ $level }}' ? 'border-teal-600 bg-teal-50 font-semibold text-navy-900' : 'border-slate-200 text-slate-600 hover:border-teal-300'">
                            <input type="radio" name="activity" value="{{ $level }}" x-model="activity" class="sr-only" @checked($state['activity'] === $level)>
                            <span class="flex h-5 shrink-0 items-end gap-0.5" aria-hidden="true">@for($bar = 0; $bar < 5; $bar++)<span class="w-1 rounded-full {{ $bar <= $i ? 'bg-teal-600' : 'bg-slate-200' }}" style="height: {{ 6 + $bar * 3 }}px;"></span>@endfor</span>
                            <span class="leading-snug">{{ __('health.activity_' . $level) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <p class="mt-auto text-xs text-slate-500">{{ __('care.calc_hint') }}</p>
            <noscript><button class="hd-btn-primary">{{ __('health.calculate') }}</button></noscript>
        </form>

        <div id="health-results" x-ref="results" class="flex flex-col gap-6 xl:col-span-3" aria-live="polite">
            @if($results && !$results['minor'])
                @php
                    // Yarim daire gosterge 15-40 arasini kapsar; esikler Dunya Saglik Orgutu siniflaridir.
                    $point = function (float $bmi, float $radius) {
                        $angle = M_PI * (1 - (min(40, max(15, $bmi)) - 15) / 25);

                        return round(110 + $radius * cos($angle), 2) . ' ' . round(110 - $radius * sin($angle), 2);
                    };
                    $arcs = [[15, 18.5, '#7dd3fc'], [18.5, 25, '#34d399'], [25, 30, '#fbbf24'], [30, 40, '#fb923c']];
                @endphp
                <section class="hd-passport flex flex-1 flex-col justify-center gap-8 p-6 sm:p-8 md:flex-row md:items-center">
                    <div class="relative mx-auto w-full max-w-[290px] shrink-0">
                        <svg viewBox="0 0 220 122" class="w-full" role="img" aria-label="{{ __('health.bmi_title') }}: {{ $number($results['bmi']) }}">
                            @foreach($arcs as [$from, $to, $color])
                                <path d="M {{ $point($from + ($loop->first ? 0 : 0.25), 92) }} A 92 92 0 0 1 {{ $point($to - ($loop->last ? 0 : 0.25), 92) }}" fill="none" stroke="{{ $color }}" stroke-width="15" />
                            @endforeach
                            <path d="M {{ $point($results['bmi'], 70) }} L {{ $point($results['bmi'], 104) }}" stroke="#fff" stroke-width="5" stroke-linecap="round" />
                        </svg>
                        <div class="absolute inset-x-0 bottom-0 text-center">
                            <p class="font-display text-5xl font-extrabold leading-none tracking-tight">{{ $number($results['bmi']) }}</p>
                            <p class="mt-1.5 text-xs text-white/70">{{ __('health.bmi_title') }}</p>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm text-white/70">{{ __('care.your_results') }}</p>
                        <p class="mt-1 font-display text-3xl font-extrabold tracking-tight">{{ __('health.bmi_' . $results['category']) }}</p>
                        <p class="mt-3 max-w-sm text-sm leading-relaxed text-white/85">{{ __('health.healthy_range', ['min' => $number($results['range'][0]), 'max' => $number($results['range'][1])]) }}</p>
                    </div>
                </section>

                <div class="grid flex-1 gap-4 sm:grid-cols-2">
                    @foreach([
                        ['health.calories_title', $results['calories'], 'kcal', __('health.calories_result', ['kcal' => $results['calories'], 'bmr' => $results['bmr']]), 'sparkle', 'bg-orange-50 text-orange-800'],
                        ['health.ideal_title', $number($results['ideal']), 'kg', __('health.ideal_result', ['kg' => $number($results['ideal'])]), 'heart', 'bg-teal-50 text-teal-700'],
                        ['care.pulse_title', $results['pulse'][0] . '-' . $results['pulse'][1], '', __('care.pulse_result'), 'pulse', 'bg-red-50 text-red-700'],
                        ['care.water_title', $number($results['water']), 'L', __('care.water_result'), 'flask', 'bg-sky-50 text-sky-700'],
                    ] as [$titleKey, $value, $unit, $text, $iconName, $tone])
                        <section class="hd-card p-5">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                                <h3 class="text-sm font-semibold text-slate-600">{{ __($titleKey) }}</h3>
                            </div>
                            <p class="mt-3 font-display text-3xl font-extrabold tracking-tight text-navy-900">{{ $value }}@if($unit)<span class="ml-1 text-base font-semibold text-slate-500">{{ $unit }}</span>@endif</p>
                            <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $text }}</p>
                        </section>
                    @endforeach
                </div>
            @else
                <section class="hd-passport flex flex-1 flex-col items-center justify-center gap-5 p-8 text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-white/15">{{ \App\Support\Icons::svg($results ? 'users' : 'chart', 'w-8 h-8', '1.5') }}</span>
                    <p class="max-w-md leading-relaxed text-white/90">{{ $results ? __('health.under18') : ($errors->first() ?: __('care.calc_empty')) }}</p>
                </section>
            @endif
        </div>
    </div>

    <p class="mt-6 text-xs leading-relaxed text-slate-500">{{ __('health.disclaimer') }}</p>
</x-app-layout>
