@props(['type', 'fields', 'saved'])

{{-- fields: gonderilecek [ad, deger] ciftlerini donduren JS ifadesi; saved: yeni sablonu listeye ekleyen JS ifadesi --}}
<div x-data="templateSaver(@js(['url' => route('doctor.templates.store'), 'type' => $type]))" class="flex flex-wrap items-center gap-2">
    <button type="button" x-show="!naming" @click="naming = true; state = ''; $nextTick(() => $refs.name.focus())" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-teal-700">{{ \App\Support\Icons::svg('copy', 'w-4 h-4', '1.75') }}{{ __('visit.save_template') }}</button>
    <span x-show="naming" x-cloak class="flex flex-wrap items-center gap-2">
        <input x-ref="name" x-model="name" maxlength="80" class="hd-input !w-48 !py-1.5 text-sm" placeholder="{{ __('visit.template_name') }}" aria-label="{{ __('visit.template_name') }}" @keydown.enter.prevent="name.trim() && save({{ $fields }}, (template) => {{ $saved }})">
        <button type="button" class="hd-btn-sm hd-btn-sm--success" :disabled="!name.trim()" @click="save({{ $fields }}, (template) => {{ $saved }})">{{ __('care.save') }}</button>
        <button type="button" class="text-sm text-slate-500" @click="naming = false">{{ __('care.cancel') }}</button>
    </span>
    <span x-show="state === 'saved'" x-cloak class="text-sm font-semibold text-emerald-700" role="status">{{ __('visit.template_saved') }}</span>
    <span x-show="state === 'failed'" x-cloak class="text-sm font-semibold text-red-700" role="alert">{{ __('visit.template_failed') }}</span>
</div>
