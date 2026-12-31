<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('nav.appointments') }}</h2>
            <a href="{{ route('staff.patients.index') }}" class="hd-btn-primary">{{ __('nav.book_appointment') }}</a>
        </div>
    </x-slot>

    <x-flash-errors field="status" />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <nav class="hd-tabs">
            @foreach(['upcoming', 'past', 'all'] as $option)
                <a href="{{ route('staff.appointments.index', array_filter(['when' => $option, 'status' => request('status'), 'search' => request('search')], 'is_string')) }}" class="hd-tab" aria-selected="{{ $when === $option ? 'true' : 'false' }}" @if($when === $option) aria-current="page" @endif>{{ __('staff.when_' . $option) }}</a>
            @endforeach
        </nav>
        <form method="GET" class="flex w-full flex-wrap gap-3 sm:w-auto sm:flex-nowrap">
            <input type="hidden" name="when" value="{{ $when }}">
            <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('admin.search_appointment_placeholder') }}" aria-label="{{ __('admin.search_appointment_placeholder') }}" class="hd-input min-w-0 flex-1 basis-full sm:w-64 sm:basis-auto">
            <select name="status" data-auto-submit aria-label="{{ __('admin.status_col') }}" class="hd-input min-w-0 flex-1 sm:!w-auto sm:flex-none">
                <option value="">{{ __('admin.all_statuses') }}</option>
                @foreach(['pending', 'confirmed', 'completed', 'cancelled', 'no_show'] as $state)
                    <option value="{{ $state }}" @selected(request('status') === $state)>{{ __('status.' . $state) }}</option>
                @endforeach
            </select>
            <button class="hd-btn-secondary shrink-0">{{ __('admin.filter') }}</button>
        </form>
    </div>

    @if($appointments->isEmpty())
        <p class="hd-card p-8 text-center text-sm text-slate-500">{{ __('admin.no_results') }}</p>
    @else
        <div class="space-y-6">
            @foreach($appointments->getCollection()->groupBy(fn ($appointment) => $appointment->scheduled_at->toDateString()) as $rows)
                @php $day = $rows->first()->scheduled_at; @endphp
                <section class="hd-card p-5 sm:p-6">
                    <h3 class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="hd-card-title">{{ $day->translatedFormat('j F Y, l') }}</span>
                        @if($day->isToday())<span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ __('ui.today') }}</span>@endif
                        <span class="text-sm text-slate-500">{{ __('staff.count_appointments', ['count' => $rows->count()]) }}</span>
                    </h3>
                    <div class="space-y-3">
                        @foreach($rows as $appointment)<x-staff-appointment-row :appointment="$appointment" />@endforeach
                    </div>
                </section>
            @endforeach
        </div>
        <x-pager :paginator="$appointments" />
    @endif
</x-app-layout>
