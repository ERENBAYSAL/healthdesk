@php
    $types = ['pressure' => 'heart', 'glucose' => 'flask', 'weight' => 'chart'];
    $tab = old('type', request('tab'));
    $tab = in_array($tab, ['pressure', 'glucose', 'weight', 'labs'], true) ? $tab : 'pressure';
@endphp

<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('care.tracking_title') }}</h2></x-slot>

    <x-form-errors />

    @if(session('care_warning'))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm leading-relaxed text-red-900" role="alert">
            <span class="mt-0.5 shrink-0">{{ \App\Support\Icons::svg('heart', 'w-5 h-5', '2') }}</span>
            <p>{{ __(session('care_warning')) }}</p>
        </div>
    @endif

    <div x-data="{ tab: '{{ $tab }}' }">
        <div class="hd-tabs mb-6" role="tablist">
            @foreach([...array_keys($types), 'labs'] as $type)
                <button type="button" role="tab" class="hd-tab" :aria-selected="tab === '{{ $type }}'" @click="tab = '{{ $type }}'">{{ __('care.type_' . $type) }}</button>
            @endforeach
        </div>

        @foreach($types as $type => $icon)
            @php $data = $series[$type]; $last = $data['rows']->first(); @endphp
            <div x-show="tab === '{{ $type }}'" class="grid gap-6 xl:grid-cols-3" @if($tab !== $type) style="display:none;" @endif>
                <section class="hd-card p-5 sm:p-6 xl:col-span-2">
                    <div class="mb-6 flex items-end justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500">{{ __('care.latest') }}</p>
                            <p class="font-display text-4xl font-extrabold tracking-tight text-navy-900">{{ $last?->label() ?? '—' }}</p>
                        </div>
                        @if($last)<p class="font-mono-data text-sm text-slate-500">{{ $last->measured_at->translatedFormat('j M Y, H:i') }}</p>@endif
                    </div>

                    @if($data['rows']->count() >= 2)
                        <x-trend-chart :lines="$data['lines']" :unit="$data['unit']" :label="__('care.type_' . $type)" />
                        @if($data['reference'])<p class="mt-3 text-xs text-slate-500">{{ __('care.reference', ['range' => $data['reference']]) }}</p>@endif
                    @else
                        <p class="rounded-2xl bg-slate-50 p-5 text-sm text-slate-500">{{ $last ? __('care.one_more') : __('care.no_measurements') }}</p>
                    @endif
                </section>

                <form method="POST" action="{{ route('tracking.store') }}" class="hd-card flex flex-col gap-4 p-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <h3 class="hd-card-title !mt-0">{{ __('care.add_measurement') }}</h3>
                    @php $keep = old('type') === $type; @endphp
                    @if($type === 'pressure')
                        <div class="grid grid-cols-2 gap-3">
                            <label class="block"><span class="hd-label">{{ __('care.systolic') }}</span><input class="hd-input" type="number" inputmode="numeric" name="value" min="60" max="260" placeholder="120" value="{{ $keep ? old('value') : '' }}" required></label>
                            <label class="block"><span class="hd-label">{{ __('care.diastolic') }}</span><input class="hd-input" type="number" inputmode="numeric" name="value2" min="30" max="160" placeholder="80" value="{{ $keep ? old('value2') : '' }}" required></label>
                        </div>
                    @else
                        <label class="block"><span class="hd-label">{{ __('care.type_' . $type) }} ({{ $data['unit'] }})</span><input class="hd-input" type="number" inputmode="decimal" name="value" {!! $type === 'glucose' ? 'min="20" max="600" step="1"' : 'min="1" max="400" step="0.1"' !!} value="{{ $keep ? old('value') : '' }}" required></label>
                    @endif
                    @if($type === 'glucose')
                        <label class="block"><span class="hd-label">{{ __('care.context') }}</span>
                            <select name="context" class="hd-input">
                                <option value="fasting">{{ __('care.fasting') }}</option>
                                <option value="after_meal" @selected($keep && old('context') === 'after_meal')>{{ __('care.after_meal') }}</option>
                            </select>
                        </label>
                    @endif
                    <label class="block"><span class="hd-label">{{ __('care.measured_at') }}</span><input class="hd-input" type="datetime-local" name="measured_at" max="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $keep ? old('measured_at') : now()->format('Y-m-d\TH:i') }}" required></label>
                    <button class="hd-btn-primary w-full justify-center">{{ __('care.save') }}</button>
                    <p class="mt-auto text-xs leading-relaxed text-slate-500">{{ __('care.tracking_note') }}</p>
                </form>

                @if($last)
                    <section class="hd-card p-5 sm:p-6 xl:col-span-3">
                        <h3 class="hd-card-title mb-2">{{ __('care.history') }}</h3>
                        <ul class="gap-x-12 text-sm md:grid md:grid-cols-2">
                            @foreach($data['rows'] as $row)
                                <li class="flex items-center gap-3 border-b border-slate-100 py-2.5">
                                    <span class="font-mono-data flex-1 text-slate-500">{{ $row->measured_at->format('d.m.Y H:i') }}</span>
                                    @if($row->context)<span class="text-xs text-slate-500">{{ __('care.' . $row->context) }}</span>@endif
                                    <span class="font-semibold text-navy-900">{{ $row->label() }}</span>
                                    <x-confirm-action :action="route('tracking.destroy', $row)" method="DELETE" :label="__('care.delete')" :title="__('care.delete_measurement')" trigger="rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:bg-red-50 hover:text-red-700">{{ $row->label() }}, {{ $row->measured_at->format('d.m.Y H:i') }}</x-confirm-action>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endforeach

        <section x-show="tab === 'labs'" class="hd-card p-5 sm:p-6" @if($tab !== 'labs') style="display:none;" @endif>
            <h3 class="hd-card-title mb-5">{{ __('care.trends_title') }}</h3>
            @if($trends->isEmpty())
                <p class="text-sm text-slate-500">{{ __('care.no_trends') }}</p>
            @else
                <x-lab-trends :trends="$trends" />
                <p class="mt-5 text-xs text-slate-500">{{ __('care.tracking_note') }}</p>
            @endif
        </section>
    </div>
</x-app-layout>
