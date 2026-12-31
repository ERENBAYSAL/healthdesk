@php
    $groups = [
        ['duration', 'triage.duration_question', ['new' => ['clock', 'bg-sky-50 text-sky-700'], 'few_days' => ['calendar', 'bg-sky-50 text-sky-700'], 'week_plus' => ['list', 'bg-sky-50 text-sky-700']]],
        ['severity', 'triage.severity_question', ['mild' => [1, '#10b981'], 'moderate' => [2, '#f59e0b'], 'severe' => [3, '#dc2626']]],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('triage.title') }}</h2>
    </x-slot>

    @include('triage._progress', ['step' => 3])

    <form method="POST" action="{{ route('triage.analyze') }}" class="mt-6" x-data="{ duration: @js(old('duration', '')), severity: @js(old('severity', '')) }">
        @csrf

        @foreach($groups as [$name, $titleKey, $options])
            <fieldset class="mb-8">
                <legend class="mb-4 font-display text-xl font-extrabold tracking-tight text-navy-900">{{ __($titleKey) }}</legend>
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach($options as $value => $look)
                        @php
                            // "Hafif — gunluk hayatimi etkilemiyor": ilk bolum baslik, kalani aciklama olur.
                            [$title, $detail] = array_pad(preg_split('/\s*[—–]+\s*/u', __("triage.{$name}_{$value}"), 2), 2, null);
                        @endphp
                        <label class="hd-card flex cursor-pointer items-center gap-4 p-5 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-500 md:flex-col md:items-start md:gap-6" :class="{{ $name }} === '{{ $value }}' ? 'hd-picked' : 'hover:border-teal-400'">
                            <input type="radio" name="{{ $name }}" value="{{ $value }}" x-model="{{ $name }}" class="sr-only" required>
                            @if($name === 'duration')
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $look[1] }}">{{ \App\Support\Icons::svg($look[0], 'w-6 h-6', '1.75') }}</span>
                            @else
                                <span class="flex h-12 shrink-0 items-end gap-1.5" aria-hidden="true">@for($bar = 1; $bar <= 3; $bar++)<span class="w-3 rounded-full {{ $bar > $look[0] ? 'bg-slate-200' : '' }}" style="height: {{ 14 + $bar * 11 }}px; {{ $bar <= $look[0] ? 'background:' . $look[1] : '' }}"></span>@endfor</span>
                            @endif
                            <span>
                                <span class="block font-semibold text-navy-900">{{ $title }}</span>
                                @if($detail)<span class="mt-1 block text-sm text-slate-500">{{ $detail }}</span>@endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get($name)" class="mt-3" />
            </fieldset>
        @endforeach

        <div class="hd-card flex flex-wrap items-center justify-between gap-4 p-4 sm:px-6">
            <a href="{{ route('triage.step2') }}" class="text-sm font-semibold text-slate-500 hover:text-navy-900">{{ __('triage.back') }}</a>
            <button class="hd-btn-primary" :class="!(duration && severity) && 'opacity-50'">{{ __('triage.see_result') }}</button>
        </div>
    </form>
</x-app-layout>
