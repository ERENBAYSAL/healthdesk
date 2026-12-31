@props(['lines', 'unit' => '', 'low' => null, 'high' => null, 'label' => ''])

{{--
    Zaman cizgisi grafigi. lines: [seri adi => [['at' => Carbon, 'value' => float, 'label' => string], ...]] (en cok iki seri).
    Yazilar SVG disinda durur; boylece telefonda kuculmez. Degerlerin tablosu grafigin altindaki listededir.
--}}
@php
    $series = collect($lines)->map(fn ($points) => collect($points)->values());
    $first = $series->first();
    $all = $series->flatten(1);
    $values = $all->pluck('value')->concat(array_filter([$low, $high], fn ($v) => $v !== null));
    $spread = max($values->max() - $values->min(), 1);
    // Izgara yuvarlak sayilara oturur (1, 2, 5 ve katlari).
    $raw = $spread / 3;
    $power = 10 ** floor(log10($raw));
    $step = collect([1, 2, 5, 10])->map(fn ($n) => $n * $power)->first(fn ($s) => $s >= $raw);
    $bottom = floor(($values->min() - $spread * 0.08) / $step) * $step;
    $bottom = max(0, $bottom);
    $top = ceil(($values->max() + $spread * 0.08) / $step) * $step;
    $y = fn ($v) => round(100 - (($v - $bottom) / ($top - $bottom)) * 100, 2);
    $start = $first->first()['at']->getTimestamp();
    $length = max($first->last()['at']->getTimestamp() - $start, 1);
    $x = fn ($at) => round((($at->getTimestamp() - $start) / $length) * 100, 2);
    $ticks = range($bottom, $top, $step);
    $colors = ['hd-series-1', 'hd-series-2'];
    $tips = $first->map(fn ($point) => ['x' => $x($point['at']), 'date' => $point['at']->translatedFormat('j M Y') . ($point['at']->format('H:i') === '00:00' ? '' : ', ' . $point['at']->format('H:i')), 'label' => $point['label']]);
@endphp

<figure {{ $attributes->merge(['class' => 'hd-chart']) }} x-data="{ tips: @js($tips), at: null, near(e) { const box = this.$refs.plot.getBoundingClientRect(); const x = (e.clientX - box.left) / box.width * 100; this.at = this.tips.reduce((best, t, i) => Math.abs(t.x - x) < Math.abs(this.tips[best].x - x) ? i : best, 0); } }">
    @if($series->count() > 1)
        <figcaption class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-xs font-medium text-slate-600">
            @foreach($series->keys() as $i => $name)
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full {{ $colors[$i] }}" style="background: currentColor;"></span><span>{{ __($name) }}</span></span>
            @endforeach
        </figcaption>
    @endif

    <div class="flex gap-3">
        <div class="relative w-9 shrink-0 text-end text-[11px] text-slate-500" style="height: 190px;" aria-hidden="true">
            @foreach($ticks as $tick)
                <span class="font-mono-data absolute right-0 -translate-y-1/2" style="top: {{ $y($tick) }}%;">{{ $tick + 0 }}</span>
            @endforeach
        </div>

        <div class="relative min-w-0 flex-1 pr-2">
            <div x-ref="plot" class="relative touch-pan-y" style="height: 190px;" role="img" aria-label="{{ $label }}: {{ $first->map(fn ($p) => $p['at']->format('d.m.Y') . ' ' . $p['label'])->implode(', ') }}"
                 @pointermove="near($event)" @pointerdown="near($event)" @pointerleave="at = null">
                <svg class="absolute inset-0 h-full w-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    @if($low !== null || $high !== null)
                        <rect x="0" width="100" y="{{ $y($high ?? $top) }}" height="{{ round($y($low ?? $bottom) - $y($high ?? $top), 2) }}" class="hd-chart-band" />
                    @endif
                    @foreach($ticks as $tick)
                        <line x1="0" x2="100" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="hd-chart-grid" vector-effect="non-scaling-stroke" />
                    @endforeach
                    @foreach($series->values() as $i => $points)
                        <polyline class="{{ $colors[$i] }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" points="{{ $points->map(fn ($p) => $x($p['at']) . ',' . $y($p['value']))->implode(' ') }}" />
                    @endforeach
                </svg>
                <span x-show="at !== null" x-cloak class="absolute inset-y-0 w-px bg-slate-300" :style="at !== null ? `left:${tips[at].x}%` : ''"></span>
                @foreach($series->values() as $i => $points)
                    @foreach($points as $n => $point)
                        <span class="hd-chart-dot {{ $colors[$i] }}" :class="at === {{ $n }} && 'scale-125'" style="left: {{ $x($point['at']) }}%; top: {{ $y($point['value']) }}%;"></span>
                    @endforeach
                @endforeach
                <div x-show="at !== null" x-cloak class="pointer-events-none absolute -top-2 z-10 whitespace-nowrap rounded-xl bg-navy-900 px-3 py-2 text-xs text-white shadow-lift"
                     :style="at !== null ? `left:${tips[at].x}%; transform: translate(${tips[at].x > 60 ? '-108%' : '8%'}, 0)` : ''">
                    <p class="font-semibold" x-text="at !== null ? tips[at].label : ''"></p>
                    <p class="text-white/70" x-text="at !== null ? tips[at].date : ''"></p>
                </div>
            </div>
            <div class="font-mono-data mt-2 flex justify-between text-[11px] text-slate-500" aria-hidden="true">
                <span>{{ $first->first()['at']->translatedFormat('j M Y') }}</span>
                <span>{{ $first->last()['at']->translatedFormat('j M Y') }}</span>
            </div>
        </div>
    </div>
</figure>
