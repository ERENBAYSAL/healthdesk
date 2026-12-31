@props(['image' => null, 'message', 'size' => 'md'])

@php
    $width = $size === 'sm' ? 'w-20' : 'w-36';
    $src = $image ? \App\Support\Illustrations::url($image) : null;
@endphp

<div {{ $attributes->merge(['class' => 'text-center py-6']) }}>
    @if($src)
        <img src="{{ $src }}" alt="" loading="lazy" class="mx-auto {{ $width }} aspect-[3/4] object-cover rounded-2xl mb-4">
    @endif
    <p class="text-sm text-slate-500">{{ $message }}</p>
    {{ $slot }}
</div>
