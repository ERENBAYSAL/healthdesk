@props(['date', 'past' => false])

<span {{ $attributes->merge(['class' => 'hd-date' . ($past ? ' hd-date--past' : '')]) }}>
    <strong>{{ $date->format('j') }}</strong>
    <span class="mt-1">{{ $date->translatedFormat('M') }}</span>
</span>
