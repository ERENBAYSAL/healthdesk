<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="hd-page-title">{{ $patient->user->name }} <span class="text-gray-400 font-sans text-lg">— {{ __('clinical.patient_history_title') }}</span></h2>
        </div>
    </x-slot>

    <div class="space-y-6">
        @unless($fullAccess)
            <p class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900" role="note"><span class="shrink-0">{{ \App\Support\Icons::svg('shield', 'w-5 h-5') }}</span>{{ __('care.doctor_limited') }}</p>
        @endunless
        @if($patient->guardian_id)
            <p class="text-sm text-slate-500">{{ __('care.guardian_is', ['name' => $patient->guardian?->user?->name ?? '—']) }}</p>
        @endif

        <div x-data="{ show: false, loading: false }" class="hd-card p-6">
            <div class="flex items-center justify-between gap-3 mb-4" x-show="!show" x-cloak>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-navy-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" /></svg>
                    <p class="hd-eyebrow">{{ __('clinical.ai_summary_title') }}</p>
                </div>
                <button
                    type="button"
                    @click="loading = true; setTimeout(() => { loading = false; show = true }, 1100)"
                    x-show="!loading"
                    class="hd-btn-secondary text-sm flex items-center gap-2"
                >
                    <span x-text="loading ? '{{ __('clinical.ai_summary_loading') }}' : '{{ __('clinical.ai_summary_button') }}'"></span>
                </button>
                <span x-show="loading" class="text-sm text-gray-500">{{ __('clinical.ai_summary_loading') }}</span>
            </div>

            <div x-show="show" x-transition x-cloak>
            <div class="flex items-center gap-2 mb-4">
                <svg class="w-5 h-5 text-navy-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" /></svg>
                <p class="hd-eyebrow">{{ __('clinical.ai_summary_title') }}</p>
            </div>

            @if($totalAppointments === 0)
                <p class="text-sm text-gray-500">{{ __('clinical.ai_summary_no_visits') }}</p>
            @else
                <p class="text-sm text-gray-700 mb-5">{{ __('clinical.ai_summary_intro', ['count' => $totalAppointments]) }}</p>

                <div class="grid sm:grid-cols-2 gap-6 mb-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-2">{{ __('clinical.ai_summary_meds_title') }}</p>
                        @if($medications->isEmpty())
                            <p class="text-sm text-gray-500">{{ __('clinical.ai_summary_no_meds') }}</p>
                        @else
                            <ul class="text-sm text-gray-700 space-y-1">
                                @foreach($medications as $med)
                                    <li class="flex items-start gap-1.5"><span class="text-navy-300">•</span>{{ $med }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-2">{{ __('clinical.ai_summary_labs_title') }}</p>
                        @if($recentLabs->isEmpty())
                            <p class="text-sm text-gray-500">{{ __('clinical.ai_summary_no_labs') }}</p>
                        @else
                            <ul class="text-sm text-gray-700 space-y-1">
                                @foreach($recentLabs as $lab)
                                    <li class="flex items-start gap-1.5"><span class="text-navy-300">•</span>{{ $lab->test_name }}: <span class="font-medium">{{ $lab->result }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            <div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 p-3 text-xs">
                {{ __('clinical.ai_summary_disclaimer') }}
            </div>
            </div>
        </div>

        <div class="hd-card p-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.national_id') }}</p>
                    <p class="font-mono-data text-navy-900">{{ $patient->tc_no }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.birth_date') }}</p>
                    <p class="font-mono-data text-navy-900">{{ \Carbon\Carbon::parse($patient->birth_date)->format('d.m.Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.phone') }}</p>
                    <p class="font-mono-data text-navy-900">{{ $patient->phone }}</p>
                </div>
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('patient.medical_section') }}</h3>
            </div>
            <div class="p-6">
                @if($patient->chronic_conditions || $patient->current_medications)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 p-4 mb-5 text-sm space-y-2">
                        @if($patient->chronic_conditions)
                            <p><span class="font-semibold">{{ __('patient.chronic_conditions') }}:</span> {{ $patient->chronic_conditions }}</p>
                        @endif
                        @if($patient->current_medications)
                            <p><span class="font-semibold">{{ __('patient.current_medications') }}:</span> {{ $patient->current_medications }}</p>
                        @endif
                    </div>
                @endif

                <div class="grid sm:grid-cols-3 gap-4 text-sm mb-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.blood_type') }}</p>
                        <p class="text-navy-900">{{ $patient->blood_type ?? __('clinical.not_provided') }}</p>
                    </div>
                    @if($fullAccess)
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.height') }}</p>
                        <p class="text-navy-900">{{ $patient->height_cm ? $patient->height_cm . ' cm' : __('clinical.not_provided') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.weight') }}</p>
                        <p class="text-navy-900">{{ $patient->weight_kg ? $patient->weight_kg . ' kg' : __('clinical.not_provided') }}</p>
                    </div>
                    @endif
                </div>

                @if($fullAccess)
                <div class="grid sm:grid-cols-2 gap-4 text-sm mb-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.past_surgeries') }}</p>
                        <p class="text-navy-900">{{ $patient->past_surgeries ?? __('clinical.not_provided') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.family_history') }}</p>
                        <p class="text-navy-900">{{ $patient->family_history ?? __('clinical.not_provided') }}</p>
                    </div>
                </div>
                @endif

                <div class="grid sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.emergency_contact_name') }}</p>
                        <p class="text-navy-900">{{ $patient->emergency_contact_name ?? __('clinical.not_provided') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 mb-1">{{ __('patient.emergency_contact_phone') }}</p>
                        <p class="text-navy-900">{{ $patient->emergency_contact_phone ?? __('clinical.not_provided') }}</p>
                    </div>
                </div>

                @if($patient->organ_donor)
                    <div class="mt-5 flex items-center gap-2 text-sm text-emerald-700">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('patient.organ_donor') }}
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('clinical.appointment_history') }}</h3>
            </div>
            <div class="p-6">
                @if($appointments->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('clinical.no_records') }}</p>
                @else
                    <div class="space-y-4">
                        @foreach($appointments as $appointment)
                            <div class="hd-record hd-record--{{ $appointment->status }} flex-col items-start">
                                <div class="flex justify-between w-full mb-2">
                                    <p class="font-semibold text-navy-900 font-mono-data">{{ $appointment->scheduled_at->format('d.m.Y H:i') }}</p>
                                    <span class="hd-badge hd-badge--{{ $appointment->status }}">{{ __('status.' . $appointment->status) }}</span>
                                </div>

                                @if($appointment->prescription)
                                    <div class="text-sm text-gray-600 mt-1">
                                        <p class="font-medium text-navy-900 mb-1">{{ __('clinical.prescription_label') }}</p>
                                        <ul class="space-y-0.5">
                                            @foreach($appointment->prescription->items as $item)
                                                <li>{{ $item->medicine_name }} — {{ $item->dosage }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('clinical.encounter_notes_title') }}</h3>
            </div>
            <div class="p-6">
                @if($encounters->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('clinical.encounter_none') }}</p>
                @else
                    <div class="hd-fill-grid">
                        @foreach($encounters as $note)
                            <div class="rounded-2xl border border-slate-200 p-4 text-sm">
                                <p class="font-mono-data text-xs text-gray-400 mb-3">{{ $note->appointment?->scheduled_at?->format('d.m.Y H:i') }}</p>

                                <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.encounter_complaint') }}</p>
                                <p class="text-navy-900 mb-3" style="white-space: pre-line;">{{ $note->chief_complaint }}</p>

                                @if($note->findings)
                                    <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.encounter_findings') }}</p>
                                    <p class="text-navy-900 mb-3" style="white-space: pre-line;">{{ $note->findings }}</p>
                                @endif

                                <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.encounter_diagnosis') }}</p>
                                <p class="text-navy-900 font-medium mb-3" style="white-space: pre-line;">{{ $note->diagnosis }}</p>

                                @if($note->plan)
                                    <p class="text-xs font-medium text-slate-500 mb-1">{{ __('clinical.encounter_plan') }}</p>
                                    <p class="text-navy-900" style="white-space: pre-line;">{{ $note->plan }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if($trends->isNotEmpty())
            <section class="hd-card p-5 sm:p-6">
                <h3 class="hd-card-title mb-5">{{ __('care.trends_title') }}</h3>
                <x-lab-trends :trends="$trends" />
            </section>
        @endif

        @if(collect($series)->contains(fn ($data) => $data['rows']->isNotEmpty()))
            <section class="hd-card p-5 sm:p-6">
                <h3 class="hd-card-title mb-5">{{ __('care.home_values') }}</h3>
                <div class="hd-fill-grid">
                    @foreach($series as $type => $data)
                        @if($data['rows']->isNotEmpty())
                            <div class="rounded-2xl border border-slate-200 p-5">
                                <div class="mb-4 flex items-baseline justify-between gap-2">
                                    <h4 class="font-semibold text-navy-900">{{ __('care.type_' . $type) }}</h4>
                                    <p class="text-xs text-slate-500">{{ $data['rows']->first()->measured_at->format('d.m.Y') }}</p>
                                </div>
                                @if($data['rows']->count() >= 2)
                                    <x-trend-chart :lines="$data['lines']" :unit="$data['unit']" :label="__('care.type_' . $type)" />
                                @endif
                                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                                    @foreach($data['rows']->take(4) as $row)
                                        <li class="flex justify-between py-1.5"><span class="font-mono-data text-slate-500">{{ $row->measured_at->format('d.m.Y H:i') }}@if($row->context), {{ __('care.' . $row->context) }}@endif</span><span class="font-semibold text-navy-900">{{ $row->label() }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('clinical.lab_results') }}</h3>
            </div>
            <div class="p-6">
                @if($labResults->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('clinical.no_records') }}</p>
                @else
                    <div class="hd-fill-grid">
                        @foreach($labResults as $result)
                            <div class="rounded-2xl border border-slate-200 p-3 flex justify-between items-center">
                                <div>
                                    <p class="font-medium text-navy-900 text-sm">{{ $result->test_name }}</p>
                                    <p class="text-xs text-gray-500 font-mono-data">{{ $result->tested_at->format('d.m.Y') }}</p>
                                </div>
                                <span class="text-sm font-semibold text-navy-900">{{ $result->result }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if($fullAccess)
        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('clinical.triage_history') }}</h3>
            </div>
            <div class="p-6">
                @if($triageResults->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('clinical.no_records') }}</p>
                @else
                    <div class="hd-fill-grid">
                        @foreach($triageResults as $result)
                            <div class="rounded-2xl border border-slate-200 p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <p class="font-medium text-navy-900 text-sm">{{ $result->category_name }}</p>
                                        <p class="text-xs text-gray-500">{{ __('specialties.' . $result->specialty) }}</p>
                                    </div>
                                    <span class="hd-badge" style="{{ $result->urgency_level === 'critical' ? 'background:#fee2e2;color:#991b1b;' : ($result->urgency_level === 'moderate' ? 'background:#fef3c7;color:#92400e;' : 'background:#d1fae5;color:#065f46;') }}">
                                        {{ __('clinical.urgency_' . $result->urgency_level) }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 font-mono-data">{{ $result->created_at->format('d.m.Y H:i') }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
