@props(['points', 'title', 'money' => false])

{{-- Tek seri: dikey cubuklar, deger cubugun ustunde yazar. --}}
@php
    $max = max(1, $points->max('value'));
    $text = fn ($value) => $money ? number_format($value, 0) : (string) $value;
@endphp

<section class="hd-card flex flex-col p-5 sm:p-6">
    <h3 class="hd-card-title mb-5">{{ $title }}</h3>
    @if($points->sum('value') == 0)
        <p class="text-sm text-slate-500">{{ __('visit.no_data') }}</p>
    @else
        <ol class="mt-auto flex items-end gap-1.5 sm:gap-2" style="height: 200px;">
            @foreach($points as $point)
                <li class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end" title="{{ $point['label'] }}: {{ $text($point['value']) }}">
                    @php $height = round($point['value'] / $max * 100, 1); @endphp
                    <span class="flex min-h-0 w-full flex-1 justify-center border-b border-slate-200 pt-6">
                        <span class="relative h-full w-full max-w-[36px]">
                            @if($point['value'])
                                <span class="absolute inset-x-0 bottom-0 rounded-t transition-opacity group-hover:opacity-80" style="background: #2b76f5; height: {{ $height }}%;"></span>
                                <span class="font-mono-data absolute left-1/2 -translate-x-1/2 whitespace-nowrap text-xs font-semibold text-navy-900" style="bottom: calc({{ $height }}% + 4px);">{{ $text($point['value']) }}</span>
                            @endif
                        </span>
                    </span>
                    <span class="mt-2 w-full truncate text-center text-xs text-slate-500">{{ $point['label'] }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</section>
