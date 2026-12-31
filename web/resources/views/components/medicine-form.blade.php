@props(['action', 'method' => 'POST', 'name' => '', 'dosage' => '', 'times' => ['09:00'], 'startsOn' => null, 'endsOn' => null, 'itemId' => null])

<form method="POST" action="{{ $action }}" class="space-y-4" x-data="{ times: @js(array_values($times)) }">
    @csrf
    @if($method !== 'POST') @method($method) @endif
    @if($itemId)<input type="hidden" name="prescription_item_id" value="{{ $itemId }}">@endif

    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block"><span class="hd-label">{{ __('care.medicine_name') }}</span><input class="hd-input" name="name" maxlength="120" value="{{ $name }}" required></label>
        <label class="block"><span class="hd-label">{{ __('care.dosage') }}</span><input class="hd-input" name="dosage" maxlength="255" value="{{ $dosage }}"></label>
    </div>

    <fieldset>
        <legend class="hd-label">{{ __('care.times') }}</legend>
        <div class="flex flex-wrap items-center gap-2">
            <template x-for="(time, i) in times" :key="i">
                <span class="inline-flex items-center gap-1">
                    <input type="time" name="times[]" class="hd-input !w-32" x-model="times[i]" aria-label="{{ __('care.times') }}" required>
                    <button type="button" x-show="times.length > 1" @click="times.splice(i, 1)" class="rounded-lg p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-700" aria-label="{{ __('care.delete') }}">{{ \App\Support\Icons::svg('close', 'w-4 h-4', '2') }}</button>
                </span>
            </template>
            <button type="button" x-show="times.length < 6" @click="times.push('')" class="hd-btn-sm hd-btn-sm--neutral">{{ __('care.add_time') }}</button>
        </div>
    </fieldset>

    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block"><span class="hd-label">{{ __('care.starts_on') }}</span><input class="hd-input" type="date" name="starts_on" value="{{ $startsOn ?? today()->toDateString() }}" required></label>
        <label class="block"><span class="hd-label">{{ __('care.ends_on') }}</span><input class="hd-input" type="date" name="ends_on" value="{{ $endsOn }}"><span class="mt-1 block text-xs text-slate-500">{{ __('care.ends_hint') }}</span></label>
    </div>
    <button class="hd-btn-primary">{{ __('care.save') }}</button>
</form>
