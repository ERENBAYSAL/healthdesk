@props(['name', 'photo' => null])

@php
    // Doktor fotograflarinda gri fon yerine ana sayfadaki temiz gorsel kullanilir.
    $clean = $photo && preg_match('#/images/doctors/doctor-(\d+)\.jpg$#', $photo, $match) && is_file(public_path("images/home/doctor-{$match[1]}.webp"));
    $photo = $clean ? asset("images/home/doctor-{$match[1]}.webp") : $photo;
@endphp

<span {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full font-bold leading-none text-white']) }} style="background: {{ $clean ? 'linear-gradient(#cfe4ff, #6ea6ff)' : ($photo ? 'none' : \App\Support\Avatar::tone($name)) }};">
    @if($photo)
        <img src="{{ $photo }}" alt="{{ $name }}" loading="lazy" class="h-full w-full object-cover {{ $clean ? 'hd-face' : '' }}">
    @else
        {{ \App\Support\Avatar::initials($name) }}
    @endif
</span>
