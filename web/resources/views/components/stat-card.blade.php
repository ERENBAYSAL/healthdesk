@props(['label', 'value', 'icon' => null, 'href' => null, 'tone' => 'teal', 'color' => null])

@php
    $tones = [
        'teal' => 'bg-teal-50 text-teal-700',
        'blue' => 'bg-sky-50 text-sky-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'hd-stat flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:gap-4' . ($href ? ' transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lift' : '')]) }}>
    @if($icon)
        <span class="h-10 w-10 sm:h-12 sm:w-12 rounded-2xl flex items-center justify-center shrink-0 {{ $tones[$tone] ?? $tones['teal'] }}">{{ $icon }}</span>
    @endif
    <div class="min-w-0">
        <p class="hd-stat-label !mb-1">{{ $label }}</p>
        <p class="hd-stat-value" @if($color) style="color: {{ $color }};" @endif>{{ $value }}</p>
    </div>
</{{ $tag }}>
