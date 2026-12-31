@php
    $role = auth()->user()->role;
    $hour = (int) now()->format('G');
    $greeting = $hour < 5 || $hour >= 18 ? 'ui.greet_evening' : ($hour < 12 ? 'ui.greet_morning' : 'ui.greet_day');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __($greeting, ['name' => Auth::user()->name]) }}</h2>
        <p class="text-sm text-slate-500">{{ now()->translatedFormat('j F Y, l') }}</p>
    </x-slot>

    @if($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($role === 'patient')
        @include('dashboard.patient')
    @elseif($role === 'doctor')
        @include('dashboard.doctor')
    @endif
</x-app-layout>
