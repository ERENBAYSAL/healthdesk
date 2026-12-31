@props(['invoice', 'patient'])

@php $split = \App\Models\Invoice::calculateSgkSplit((float) $invoice->amount, (bool) $patient->has_sgk); @endphp

<x-confirm-action :action="route('staff.invoices.collect', $invoice)" method="POST" :label="__('admin.mark_as_paid')" :title="__('admin.confirm_delete_title')" trigger="hd-btn-sm hd-btn-sm--confirm" :danger="false">
    <p class="font-semibold">{{ $patient->user->name }}</p>
    <p class="mt-1 text-slate-500">{{ __('staff.patient_pays') }}: <span class="font-mono-data font-semibold text-navy-900">{{ number_format($split['payable'], 2) }} ₺</span></p>
</x-confirm-action>
