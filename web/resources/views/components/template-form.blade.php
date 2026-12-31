@props(['type', 'template' => null])

@php
    $content = $template?->content ?? [];
    $rows = $content['medicines'] ?? [['name' => '', 'dosage' => '']];
@endphp

<form method="POST" action="{{ $template ? route('doctor.templates.update', $template) : route('doctor.templates.store') }}" class="space-y-4" @if($type === 'prescription') x-data="medicineRows(@js(['rows' => $rows, 'allergies' => [], 'templates' => [], 'warning' => '']))" @endif>
    @csrf
    @if($template) @method('PATCH') @endif
    <input type="hidden" name="type" value="{{ $type }}">
    <label class="block"><span class="hd-label">{{ __('visit.template_name') }}</span><input class="hd-input" name="name" maxlength="80" value="{{ $template?->name }}" required></label>
    @if($type === 'note')
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach(['chief_complaint' => 'complaint', 'findings' => 'findings', 'diagnosis' => 'diagnosis', 'plan' => 'plan'] as $field => $label)
                <label class="block"><span class="hd-label">{{ __('clinical.encounter_' . $label) }}</span><textarea class="hd-input" name="{{ $field }}" rows="3" @required($field === 'diagnosis')>{{ $content[$field] ?? '' }}</textarea></label>
            @endforeach
        </div>
    @else
        <x-medicine-rows />
    @endif
    <button class="hd-btn-primary">{{ __('care.save') }}</button>
</form>
