@props(['doctor', 'index' => null])

@php $cut = \App\Support\DoctorPortrait::url($doctor); @endphp

<span {{ $attributes->merge(['class' => 'hd-portrait']) }} style="background: {{ \App\Support\DoctorPortrait::color($doctor, $index) }}">
    @if($cut)
        <img src="{{ $cut }}" alt="{{ $doctor->user->name }}" loading="lazy" style="{{ \App\Support\DoctorPortrait::style($doctor) }}">
    @elseif($doctor->photo_url)
        <img src="{{ $doctor->photo_url }}" alt="{{ $doctor->user->name }}" loading="lazy" class="is-photo">
    @else
        <b>{{ \App\Support\Avatar::initials($doctor->user->name) }}</b>
    @endif
    {{ $slot }}
</span>
