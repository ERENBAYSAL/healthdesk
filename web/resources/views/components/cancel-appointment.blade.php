@props(['appointment', 'action', 'fields' => [], 'label' => null, 'trigger' => 'hd-btn-sm hd-btn-sm--danger', 'person' => null])

<x-confirm-action :action="$action" :fields="$fields" :label="$label ?? __('dashboard.cancel_appointment')" :title="__('ui.cancel_title')" :message="__('ui.cancel_body')" :trigger="$trigger">
    <p class="font-semibold">{{ $person ?? $appointment->doctor->user->name }}</p>
    <p class="font-mono-data mt-0.5 text-slate-500">{{ $appointment->scheduled_at->translatedFormat('j F Y, l') }}, {{ $appointment->scheduled_at->format('H:i') }}</p>
</x-confirm-action>
