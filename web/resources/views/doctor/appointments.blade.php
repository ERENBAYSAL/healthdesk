<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('dashboard.my_appointments') }}</h2>
    </x-slot>

    <div class="mb-6 flex flex-wrap justify-between gap-3">
        <form method="GET" class="flex min-w-0 grow basis-80 flex-col gap-3 sm:flex-row sm:max-w-2xl">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('dashboard.search_patient_placeholder') }}" class="hd-input flex-1">
            <select name="status" data-auto-submit class="hd-input sm:w-56">
                <option value="">{{ __('dashboard.all_statuses') }}</option>
                @foreach(['pending', 'confirmed', 'completed', 'cancelled', 'no_show'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('status.' . $status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="hd-btn-secondary shrink-0">{{ __('doctors.search_button') }}</button>
        </form>
        <x-export-menu type="appointments" group="doctor" />
    </div>

    <div class="hd-card">
        <div class="p-6">
            @if($appointments->isEmpty())
                <x-empty-state image="empty-appointments" :message="__('dashboard.no_appointments')" />
            @else
                <div class="space-y-3">
                    @foreach($appointments as $appointment)
                        <x-doctor-appointment-row :appointment="$appointment" :lab-test-options="$labTestOptions" />
                    @endforeach
                </div>

                <x-pager :paginator="$appointments" />
            @endif
        </div>
    </div>
</x-app-layout>
