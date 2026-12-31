@php
    $phone = function (?string $value) {
        $raw = preg_replace('/\D/', '', (string) $value);

        return strlen($raw) === 11
            ? '0 (' . substr($raw, 1, 3) . ') ' . substr($raw, 4, 3) . ' ' . substr($raw, 7, 2) . ' ' . substr($raw, 9, 2)
            : ($value ?: '—');
    };
    $completion = $patient->profileCompletion();
    $age = $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age : null;
    $bmi = $age !== null && $age >= 18 && $patient->height_cm && $patient->weight_kg
        ? $patient->weight_kg / (($patient->height_cm / 100) ** 2)
        : null;
    // Olcek 15-40 araligini gosterir; esikler Dunya Saglik Orgutu siniflarina gore 18.5, 25 ve 30.
    $bmiPosition = $bmi ? min(100, max(0, ($bmi - 15) / 25 * 100)) : 0;
    $chips = fn (?string $text) => collect(preg_split('/[,;\n]+/u', (string) $text))->map(fn ($t) => trim($t))->filter();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('patient.view_title') }}</h2>
            <x-patient-profile-edit-modal :patient="$patient" />
        </div>
    </x-slot>

    {{-- Her satirda iki kart ayni boydadir; altta bos yer kalmaz. --}}
    <div class="grid gap-6 xl:grid-cols-5">
        <div class="xl:col-span-2">
            <x-health-card :patient="$patient" :full="true" class="h-full">
                <span class="text-sm text-white/80">{{ __('patient.organ_donor') }}: <strong class="text-white">{{ $patient->organ_donor ? __('triage.yes') : __('triage.no') }}</strong></span>
            </x-health-card>
        </div>

            <section class="hd-card p-6 sm:p-7 xl:col-span-3">
                <h3 class="hd-card-title mb-5">{{ __('patient.medical_section') }}</h3>
                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    @foreach([
                        ['patient.chronic_conditions', $patient->chronic_conditions, 'heart', 'bg-red-50 text-red-700'],
                        ['patient.current_medications', $patient->current_medications, 'pill', 'bg-teal-50 text-teal-700'],
                        ['patient.past_surgeries', $patient->past_surgeries, 'doc', 'bg-sky-50 text-sky-700'],
                        ['patient.family_history', $patient->family_history, 'users', 'bg-amber-50 text-amber-700'],
                    ] as [$labelKey, $text, $iconName, $tone])
                        <div class="flex gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                            <div class="min-w-0">
                                <p class="hd-term">{{ __($labelKey) }}</p>
                                @forelse($chips($text) as $chip)
                                    <p class="text-sm font-semibold text-navy-900">{{ $chip }}</p>
                                @empty
                                    <p class="text-sm text-slate-400">{{ __('patient.not_provided') }}</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="hd-card p-6 xl:col-span-2">
                <h3 class="hd-card-title">{{ __('ui.body') }}</h3>
                <div class="mt-4 grid grid-cols-3 gap-3">
                    @foreach([
                        [__('patient.height'), $patient->height_cm ?: '—', 'cm'],
                        [__('patient.weight'), $patient->weight_kg ?: '—', 'kg'],
                        [__('health.bmi_title'), $bmi ? number_format($bmi, 1) : '—', ''],
                    ] as [$label, $value, $unit])
                        <div>
                            <p class="hd-term">{{ $label }}</p>
                            <p class="font-display text-2xl font-extrabold text-navy-900">{{ $value }}<span class="ml-1 text-sm font-semibold text-slate-400">{{ $value === '—' ? '' : $unit }}</span></p>
                        </div>
                    @endforeach
                </div>
                @if($bmi)
                    <div class="relative mt-6" aria-hidden="true">
                        <div class="flex h-2.5 gap-0.5 overflow-hidden rounded-full">
                            <span style="width:14%;background:#7dd3fc"></span><span style="width:26%;background:#34d399"></span><span style="width:20%;background:#fbbf24"></span><span style="width:40%;background:#fb923c"></span>
                        </div>
                        <span class="absolute -top-1 h-[18px] w-[18px] -translate-x-1/2 rounded-full border-4 border-white bg-navy-900 shadow" style="left: {{ round($bmiPosition, 1) }}%"></span>
                    </div>
                    <div class="font-mono-data relative mt-2 h-4 text-xs text-slate-400" aria-hidden="true">
                        <span class="absolute -translate-x-1/2" style="left:14%">18.5</span><span class="absolute -translate-x-1/2" style="left:40%">25</span><span class="absolute -translate-x-1/2" style="left:60%">30</span>
                    </div>
                @endif
            </section>

            @foreach([
                ['patient.identity_section', [
                    ['patient.tc_no', $patient->tc_no, true],
                    ['patient.birth_date', $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->format('d.m.Y') : '—', true],
                    ['patient.gender', __('patient.gender_' . ($patient->gender ?? 'unspecified')), false],
                    ['patient.phone', $phone($patient->phone), true],
                    ['account.email', $patient->contactLabel(), false],
                    ['patient.address', $patient->address ?: __('patient.not_provided'), false],
                ]],
            ] as [$sectionKey, $rows])
                <section class="hd-card p-6 sm:p-7 xl:col-span-3">
                    <h3 class="hd-card-title mb-5">{{ __($sectionKey) }}</h3>
                    <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        @foreach($rows as [$labelKey, $value, $mono])
                            <div class="min-w-0">
                                <dt class="hd-term">{{ __($labelKey) }}</dt>
                                <dd class="break-words text-sm font-semibold text-navy-900 {{ $mono ? 'font-mono-data' : '' }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach

            <section class="hd-card p-6 xl:col-span-2">
                <div class="flex items-baseline justify-between gap-3">
                    <h3 class="hd-card-title">{{ __('ui.completion') }}</h3>
                    <span class="font-display text-lg font-extrabold text-teal-700">%{{ $completion }}</span>
                </div>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $completion }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('ui.completion') }}">
                    <div class="h-full rounded-full bg-teal-600" style="width: {{ $completion }}%"></div>
                </div>
                @php $missing = $patient->missingFields(); @endphp
                @if($missing)
                    <p class="mb-2 mt-5 text-xs font-medium text-slate-500">{{ __('care.missing') }}</p>
                    <ul class="flex flex-wrap gap-2">
                        @foreach($missing as $field)<li class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ __('patient.' . $field) }}</li>@endforeach
                    </ul>
                @else
                    <p class="mt-4 text-sm leading-relaxed text-slate-500">{{ __('care.profile_done') }}</p>
                @endif
            </section>

            @foreach([
                ['patient.admin_section', [
                    ['patient.emergency_contact_name', $patient->emergency_contact_name ?: __('patient.not_provided'), false],
                    ['patient.emergency_contact_phone', $phone($patient->emergency_contact_phone), true],
                    ['patient.reminder_preference', __('patient.reminder_' . ($patient->reminder_preference ?? 'none')), false],
                    ['patient.blood_type', $patient->blood_type ?: __('patient.blood_type_unknown'), false],
                ]],
            ] as [$sectionKey, $rows])
                <section class="hd-card p-6 sm:p-7 xl:col-span-3">
                    <h3 class="hd-card-title mb-5">{{ __($sectionKey) }}</h3>
                    <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        @foreach($rows as [$labelKey, $value, $mono])
                            <div class="min-w-0">
                                <dt class="hd-term">{{ __($labelKey) }}</dt>
                                <dd class="break-words text-sm font-semibold text-navy-900 {{ $mono ? 'font-mono-data' : '' }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
    </div>
</x-app-layout>
