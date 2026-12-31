<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('nav.patients') }}</h2>
            <x-staff-patient-form-modal :trigger-label="__('admin.add_patient')" trigger-class="hd-btn-primary" />
        </div>
    </x-slot>

    <x-patient-totals :totals="$totals" />

    <form method="GET" class="mb-6 flex gap-3">
        <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('staff.find_patient') }}" aria-label="{{ __('staff.find_patient') }}" class="hd-input min-w-0 flex-1 !py-3">
        <button class="hd-btn-secondary shrink-0">{{ __('staff.search') }}</button>
    </form>

    @if($patients->isEmpty())
        <p class="hd-card p-8 text-center text-sm text-slate-500">{{ __('admin.no_results') }}</p>
    @else
        <div class="hd-fill-grid">
            @foreach($patients as $patient)
                <x-patient-card :patient="$patient">
                    <a href="{{ route('staff.appointments.create', ['patient_id' => $patient->id]) }}" class="hd-btn-primary flex-1 !py-2">{{ __('nav.book_appointment') }}</a>
                    <x-staff-patient-form-modal :patient="$patient" :trigger-label="__('admin.edit')" trigger-class="hd-btn-secondary !py-2" />
                </x-patient-card>
            @endforeach
        </div>
        <x-pager :paginator="$patients" />
    @endif
</x-app-layout>
