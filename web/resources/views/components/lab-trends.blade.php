@props(['trends'])

<div class="hd-fill-grid">
    @foreach($trends as $trend)
        <section class="rounded-2xl border border-slate-200 p-5">
            <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                <h4 class="font-semibold text-navy-900">{{ $trend['name'] }}</h4>
                <p class="text-xs text-slate-500">{{ __('care.reference', ['range' => trim($trend['range'] . ' ' . $trend['unit'])]) }}</p>
            </div>
            <x-trend-chart :lines="[$trend['name'] => $trend['points']]" :unit="$trend['unit']" :low="$trend['low']" :high="$trend['high']" :label="$trend['name']" />
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach($trend['points']->reverse()->take(4) as $point)
                    <li class="flex justify-between py-1.5"><span class="font-mono-data text-slate-500">{{ $point['at']->format('d.m.Y') }}</span><span class="font-semibold text-navy-900">{{ $point['label'] }}</span></li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
