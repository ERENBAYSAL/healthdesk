@php
    $age = $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age : null;
    $noteFields = [
        ['chief_complaint', 'clinical.encounter_complaint', 2000, true],
        ['findings', 'clinical.encounter_findings', 5000, false],
        ['diagnosis', 'clinical.encounter_diagnosis', 1000, true],
        ['plan', 'clinical.encounter_plan', 5000, false],
    ];
    $note = collect($noteFields)->mapWithKeys(fn ($field) => [$field[0] => (string) old($field[0], $encounter?->{$field[0]})]);
    $canPrescribe = !$appointment->prescription && $editable;
    $rows = collect(old('medicine_name', []))->map(fn ($name, $i) => ['name' => $name, 'dosage' => old('dosage')[$i] ?? ''])->values();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="hd-page-title">{{ __($finishing ? 'visit.title' : 'clinical.encounter_title') }}</h2>
                <p class="font-mono-data text-sm text-slate-500">{{ $appointment->scheduled_at->translatedFormat('j F Y, l H:i') }}</p>
            </div>
            <a href="{{ route('doctor.patient-history', $patient) }}" class="hd-btn-secondary" target="_blank">{{ __('visit.full_history') }}</a>
        </div>
    </x-slot>

    <x-form-errors />

    {{-- Hasta seridi: guvenlik icin gerekli bilgiler her zaman ustte --}}
    <section class="hd-passport grid gap-6 p-6 sm:p-7 lg:grid-cols-3">
        <div class="flex items-center gap-4">
            <x-avatar :name="$patient->user->name" class="h-16 w-16 text-lg ring-2 ring-white/30" />
            <div class="min-w-0">
                <p class="font-display text-2xl font-extrabold tracking-tight">{{ $patient->user->name }}</p>
                <p class="text-sm text-white/80">@if($age !== null){{ __('ui.age', ['count' => $age]) }}, @endif{{ __('patient.blood_type') }} {{ $patient->blood_type ?: '?' }}</p>
                @if($patient->guardian_id)<p class="text-sm text-white/80">{{ $patient->contactLabel() }}, {{ $patient->phone }}</p>@endif
            </div>
        </div>
        @foreach([
            ['visit.condition_note', $patient->chronic_conditions, $allergies !== []],
            ['patient.current_medications', $patient->current_medications, false],
        ] as [$labelKey, $text, $alert])
            <div class="rounded-2xl p-4" style="background: {{ $alert ? '#b91c1c' : 'rgba(255,255,255,0.1)' }};">
                <p class="flex items-center gap-1.5 text-xs text-white/80">@if($alert){{ \App\Support\Icons::svg('alert', 'w-4 h-4', '2') }}@endif{{ __($labelKey) }}</p>
                <p class="mt-1 font-semibold leading-snug">{{ $text ?: __('visit.not_stated') }}</p>
            </div>
        @endforeach
    </section>

    @unless($fullAccess)
        <p class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">{{ __('care.doctor_limited') }}</p>
    @endunless

    <div class="mt-6 grid gap-6 md:auto-cols-fr lg:grid-flow-col">
        <section class="hd-card p-5 sm:p-6">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="hd-card-title">{{ __('ui.recent_labs') }}</h3>
                @if($editable)<x-lab-result-form-modal :appointment="$appointment" :test-options="$labTestOptions" />@endif
            </div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse($labs as $lab)
                    <li class="flex justify-between gap-4 py-2"><span><span class="block font-medium text-navy-900">{{ $lab->test_name }}</span><span class="font-mono-data text-xs text-slate-500">{{ $lab->tested_at->format('d.m.Y') }}</span></span><span class="text-end font-semibold text-navy-900">{{ $lab->result }}</span></li>
                @empty
                    <li class="py-2 text-slate-500">{{ __('clinical.no_records') }}</li>
                @endforelse
            </ul>
        </section>

        @if($fullAccess)
            <section class="hd-card p-5 sm:p-6">
                <h3 class="hd-card-title mb-3">{{ __('care.home_values') }}</h3>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse($measurements as $measurement)
                        <li class="flex justify-between gap-4 py-2"><span><span class="block font-medium text-navy-900">{{ __('care.type_' . $measurement->type) }}</span><span class="font-mono-data text-xs text-slate-500">{{ $measurement->measured_at->format('d.m.Y') }}@if($measurement->context), {{ __('care.' . $measurement->context) }}@endif</span></span><span class="font-semibold text-navy-900">{{ $measurement->label() }}</span></li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('clinical.no_records') }}</li>
                    @endforelse
                </ul>
            </section>
        @endif

        <section class="hd-card p-5 sm:p-6">
            <h3 class="hd-card-title mb-3">{{ __('visit.past_notes') }}</h3>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse($pastNotes as $past)
                    <li class="py-2">
                        <p class="font-mono-data text-xs text-slate-500">{{ $past->appointment?->scheduled_at?->format('d.m.Y') }}</p>
                        <p class="font-medium text-navy-900">{{ $past->diagnosis }}</p>
                        @if($past->appointment?->prescription)<p class="text-slate-500">{{ $past->appointment->prescription->items->pluck('medicine_name')->implode(', ') }}</p>@endif
                    </li>
                @empty
                    <li class="py-2 text-slate-500">{{ __('visit.no_past_notes') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <form method="POST" action="{{ route('encounters.save', $appointment) }}" class="mt-6 space-y-6">
        @csrf
        @method('PUT')

        <section class="hd-card p-5 sm:p-7" x-data="{ note: @js($note), templates: @js($noteTemplates), useTemplate(id) { const t = this.templates.find((t) => t.id === Number(id)); if (t) Object.entries(t.content).forEach(([key, value]) => { if (value) this.note[key] = this.note[key] ? this.note[key] + '\n' + value : value; }); } }">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h3 class="hd-card-title">{{ __('clinical.encounter_title') }}</h3>
                @if($editable)
                    <template x-if="templates.length">
                        <select class="hd-input !w-auto max-w-full" aria-label="{{ __('visit.use_template') }}" @change="useTemplate($event.target.value); $event.target.value = ''">
                            <option value="">{{ __('visit.use_template') }}</option>
                            <template x-for="template in templates" :key="template.id"><option :value="template.id" x-text="template.name"></option></template>
                        </select>
                    </template>
                @endif
            </div>

            @unless($editable)
                <p class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">{{ __('clinical.encounter_locked') }}</p>
            @endunless

            <div class="grid gap-5 lg:grid-cols-2">
                @foreach($noteFields as [$name, $labelKey, $max, $must])
                    <div>
                        <label for="{{ $name }}" class="hd-label">{{ __($labelKey) }}@if($must)<span class="text-red-600" aria-hidden="true"> *</span>@endif</label>
                        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" maxlength="{{ $max }}" x-model="note.{{ $name }}" class="hd-input" @required($must) @disabled(!$editable)>{{ $note[$name] }}</textarea>
                    </div>
                @endforeach
            </div>

            @if($editable)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <x-template-saver type="note" fields="Object.entries(note)" saved="templates.push(template)" />
                    <p class="text-xs text-slate-500">{{ __('clinical.encounter_edit_hint', ['hours' => \App\Models\Encounter::EDIT_HOURS]) }}</p>
                </div>
            @endif
        </section>

        <div class="grid gap-6 {{ $editable ? 'xl:grid-cols-2' : '' }}">
            @if($appointment->prescription)
                <section class="hd-card p-5 sm:p-7">
                    <h3 class="hd-card-title mb-4">{{ __('visit.type_prescription') }}</h3>
                    <ul class="space-y-3 text-sm">
                        @foreach($appointment->prescription->items as $item)
                            <li class="flex items-start gap-3"><span class="mt-0.5 text-teal-700">{{ \App\Support\Icons::svg('pill', 'w-5 h-5', '1.75') }}</span><span><span class="block font-semibold text-navy-900">{{ $item->medicine_name }}</span><span class="text-slate-500">{{ $item->dosage }}</span></span></li>
                        @endforeach
                    </ul>
                    @if($appointment->prescription->notes)<p class="mt-4 text-sm text-slate-600">{{ $appointment->prescription->notes }}</p>@endif
                </section>
            @elseif($canPrescribe)
                <section class="hd-card p-5 sm:p-7" x-data="medicineRows(@js(['open' => $rows->isNotEmpty(), 'rows' => $rows->isNotEmpty() ? $rows : [['name' => '', 'dosage' => '']], 'allergies' => $allergies, 'templates' => $prescriptionTemplates, 'warning' => __('visit.allergy_warning')]))">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="hd-card-title">{{ __('visit.type_prescription') }}</h3>
                        <button type="button" x-show="open" x-cloak @click="open = false" class="text-sm font-semibold text-slate-500 hover:text-red-700">{{ __('visit.remove') }}</button>
                    </div>
                    <button type="button" x-show="!open" @click="open = true" class="hd-btn-secondary mt-4">{{ \App\Support\Icons::svg('plus', 'w-5 h-5') }}{{ __('visit.add_prescription') }}</button>
                    <template x-if="open">
                        <div class="mt-4">
                            <x-medicine-rows :required="false" />
                            <label class="mt-4 block"><span class="hd-label">{{ __('clinical.notes') }}</span><textarea name="notes" rows="2" maxlength="5000" class="hd-input">{{ old('notes') }}</textarea></label>
                            <div class="mt-4"><x-template-saver type="prescription" fields="medicines.filter((row) => row.name).flatMap((row) => [['medicine_name[]', row.name], ['dosage[]', row.dosage]])" saved="templates.push(template)" /></div>
                            <p class="mt-3 text-xs text-slate-500">{{ __('visit.allergy_limits') }}</p>
                        </div>
                    </template>
                </section>
            @endif

            @if($editable)
                <section class="hd-card p-5 sm:p-7" x-data="followUp(@js(['url' => route('encounters.slots', $appointment), 'date' => old('follow_up_at') ? \Carbon\Carbon::parse(old('follow_up_at'))->format('Y-m-d') : '', 'slot' => old('follow_up_at', '')]))">
                    <h3 class="hd-card-title mb-4">{{ __('visit.follow_up') }}</h3>
                    @if($nextVisit)
                        <p class="mb-4 rounded-2xl bg-teal-50 p-3 text-sm font-semibold text-teal-800">{{ __('visit.next_visit') }}: {{ $nextVisit->scheduled_at->translatedFormat('j F Y, l H:i') }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="hd-btn-sm hd-btn-sm--neutral" :class="!date && '!border-teal-600 !text-teal-700'" @click="clear()">{{ __('visit.no_follow_up') }}</button>
                        @foreach([7, 14, 28] as $days)
                            <button type="button" class="hd-btn-sm hd-btn-sm--neutral" @click="inDays({{ $days }})">{{ __('visit.in_days', ['count' => $days]) }}</button>
                        @endforeach
                        <label class="inline-flex items-center gap-2 text-sm text-slate-500">{{ __('visit.other_date') }}<input type="date" x-model="date" @change="load()" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Support\SlotFinder::HORIZON_DAYS)->toDateString() }}" class="hd-input !w-40 !py-1.5 text-sm"></label>
                    </div>
                    <input type="hidden" name="follow_up_at" :value="slot">
                    <div x-show="date" x-cloak class="mt-5">
                        <p class="hd-term" x-show="slots.length">{{ __('visit.choose_time') }}</p>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-5">
                            <template x-for="item in slots" :key="item.starts_at">
                                <button type="button" @click="slot = item.starts_at" class="font-mono-data rounded-xl border py-2 text-sm font-semibold transition-colors" :class="slot === item.starts_at ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 text-navy-900 hover:border-teal-400'" x-text="item.time"></button>
                            </template>
                        </div>
                        <p class="text-sm text-slate-500" x-show="!loading && !slots.length" x-text="message || @js(__('visit.no_free_time'))"></p>
                    </div>
                </section>
            @endif
        </div>

        @if($editable)
            <div class="hd-card flex flex-wrap items-center justify-between gap-4 p-5 sm:px-7">
                <p class="max-w-xl text-sm text-slate-500">{{ $finishing ? __('visit.finish_hint') : '' }}</p>
                <button class="hd-btn-primary">{{ __($finishing ? 'visit.finish' : 'clinical.encounter_save') }}</button>
            </div>
        @endif
    </form>
</x-app-layout>
