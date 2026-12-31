<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('doctor.records_title') }}</h2>
    </x-slot>

    <div class="mb-6">
        <form method="GET" class="max-w-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('dashboard.search_patient_placeholder') }}" class="hd-input">
        </form>
    </div>

    <div class="space-y-6">
        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('doctor.my_prescriptions_title') }}</h3>
            </div>
            <div class="p-6">
                @if($prescriptions->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('clinical.no_records')" />
                @else
                    <div class="space-y-3">
                        @foreach($prescriptions as $prescription)
                            <div class="rounded-2xl border border-slate-200 p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <a href="{{ route('doctor.patient-history', $prescription->appointment->patient) }}" class="font-semibold text-navy-900 hover:underline">{{ $prescription->appointment->patient->user->name }}</a>
                                    <span class="text-xs text-gray-400 font-mono-data">{{ $prescription->appointment->scheduled_at->format('d.m.Y') }}</span>
                                </div>
                                <ul class="text-sm text-gray-600 space-y-0.5">
                                    @foreach($prescription->items as $item)
                                        <li>{{ $item->medicine_name }} — {{ $item->dosage }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('doctor.my_lab_results_title') }}</h3>
            </div>
            <div class="p-6">
                @if($labResults->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('clinical.no_records')" />
                @else
                    <div class="space-y-2">
                        @foreach($labResults as $result)
                            <div class="rounded-2xl border border-slate-200 p-3 flex justify-between items-center">
                                <div>
                                    <a href="{{ route('doctor.patient-history', $result->patient) }}" class="font-medium text-navy-900 text-sm hover:underline">{{ $result->patient->user->name }}</a>
                                    <p class="text-xs text-gray-500 font-mono-data">{{ $result->test_name }} — {{ $result->tested_at->format('d.m.Y') }}</p>
                                </div>
                                <span class="text-sm font-semibold text-navy-900">{{ $result->result }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
