<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('doctors.title') }}</h2>
    </x-slot>

    <div class="mb-8">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 max-w-2xl">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('doctors.search_placeholder') }}" class="hd-input flex-1">
            <select name="specialty" data-auto-submit class="hd-input sm:w-56">
                <option value="">{{ __('doctors.all_specialties') }}</option>
                @foreach($specialties as $specialty)
                    <option value="{{ $specialty }}" {{ request('specialty') == $specialty ? 'selected' : '' }}>{{ __('specialties.' . $specialty) }}</option>
                @endforeach
            </select>
            <button type="submit" class="hd-btn-secondary shrink-0">{{ __('doctors.search_button') }}</button>
        </form>
    </div>

    @if($doctors->isEmpty())
        @include('doctors._empty')
    @else
        <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach($doctors as $doctor)
                <x-doctor-card :doctor="$doctor" :book-route="route('appointments.book')" :waitlist="auth()->user()->role === 'patient'" />
            @endforeach
        </div>
    @endif
</x-app-layout>
