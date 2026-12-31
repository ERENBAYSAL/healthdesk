<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('care.family_title') }}</h2></x-slot>

    <x-form-errors />
    <p class="mb-6 max-w-2xl text-sm text-slate-500">{{ __('care.family_desc') }}</p>

    <div class="space-y-6" x-data="{ adding: @js($children->isEmpty() || $errors->any()) }">
        <div class="hd-fill-grid">
            @forelse($children as $child)
                @php $next = $child->appointments->first(); @endphp
                <section class="hd-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-center gap-4">
                        <x-avatar :name="$child->user->name" class="h-14 w-14 text-base" />
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-navy-900">{{ $child->user->name }}</h3>
                            <p class="text-sm text-slate-500">{{ __('ui.age', ['count' => \Carbon\Carbon::parse($child->birth_date)->age]) }}@if($child->blood_type), {{ __('patient.blood_type') }} {{ $child->blood_type }}@endif</p>
                            @if($next)<p class="font-mono-data mt-1 text-sm font-semibold text-teal-700">{{ $next->scheduled_at->translatedFormat('j F, H:i') }}, {{ $next->doctor->user->name }}</p>@endif
                        </div>
                    </div>
                    @if($child->isMinor())
                        <div class="mt-5 flex flex-wrap gap-2">
                            <a href="{{ route('appointments.book', ['profile' => $child->id]) }}" class="hd-btn-primary">{{ \App\Support\Icons::svg('plus', 'w-5 h-5') }}{{ __('nav.book_appointment') }}</a>
                            <a href="{{ route('dashboard', ['profile' => $child->id]) }}" class="hd-btn-secondary">{{ __('care.open_profile') }}</a>
                            <x-confirm-action :action="route('family.destroy', $child)" method="DELETE" :label="__('care.delete')" :title="__('care.remove_child', ['name' => $child->user->name])" trigger="rounded-xl px-4 py-2.5 text-sm font-medium text-slate-500 hover:bg-red-50 hover:text-red-700" />
                        </div>
                    @else
                        <p class="mt-4 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900">{{ __('care.child_adult') }}</p>
                    @endif
                </section>
            @empty
            @endforelse
            <button type="button" x-show="!adding" @click="adding = true; $nextTick(() => $refs.name.focus())" class="flex min-h-[150px] items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white p-6 font-semibold text-teal-700 transition-colors hover:border-teal-400">
                {{ \App\Support\Icons::svg('plus', 'w-7 h-7') }}{{ __('care.add_child') }}
            </button>
        </div>

        <form method="POST" action="{{ route('family.store') }}" x-show="adding" @if($children->isNotEmpty() && !$errors->any()) style="display:none;" @endif class="hd-card grid gap-4 p-5 sm:p-7 md:grid-cols-2">
            @csrf
            <h3 class="hd-card-title md:col-span-2">{{ __('care.add_child') }}</h3>
            <label class="block"><span class="hd-label">{{ __('care.child_name') }}</span><input x-ref="name" class="hd-input" name="name" maxlength="255" value="{{ old('name') }}" required></label>
            <label class="block"><span class="hd-label">{{ __('patient.tc_no') }}</span><input class="hd-input" name="tc_no" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" value="{{ old('tc_no') }}" required></label>
            <label class="block"><span class="hd-label">{{ __('patient.birth_date') }}</span><input class="hd-input" type="date" name="birth_date" min="{{ today()->subYears(18)->addDay()->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ old('birth_date') }}" required></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block"><span class="hd-label">{{ __('patient.gender') }}</span>
                    <select name="gender" class="hd-input">
                        <option value="">{{ __('patient.gender_unspecified') }}</option>
                        <option value="female" @selected(old('gender') === 'female')>{{ __('patient.gender_female') }}</option>
                        <option value="male" @selected(old('gender') === 'male')>{{ __('patient.gender_male') }}</option>
                    </select>
                </label>
                <label class="block"><span class="hd-label">{{ __('patient.blood_type') }}</span>
                    <select name="blood_type" class="hd-input">
                        <option value="">{{ __('patient.blood_type_unknown') }}</option>
                        @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', '0+', '0-'] as $blood)<option @selected(old('blood_type') === $blood)>{{ $blood }}</option>@endforeach
                    </select>
                </label>
            </div>
            <label class="block md:col-span-2"><span class="hd-label">{{ __('patient.chronic_conditions') }}</span><textarea class="hd-input" name="chronic_conditions" rows="2" maxlength="1000">{{ old('chronic_conditions') }}</textarea></label>
            <label class="flex items-start gap-3 md:col-span-2 text-sm text-slate-700"><input type="checkbox" name="guardian_confirm" value="1" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500" required><span>{{ __('care.guardian_confirm') }}</span></label>
            <button class="hd-btn-primary justify-center md:col-span-2">{{ __('care.add_child') }}</button>
        </form>
    </div>
</x-app-layout>
