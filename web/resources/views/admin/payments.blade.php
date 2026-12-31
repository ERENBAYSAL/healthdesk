<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.payments_title') }}</h2>
    </x-slot>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <section class="hd-passport p-6 sm:p-7">
            <p class="text-sm text-white/80">{{ __('admin.monthly_revenue') }}</p>
            <p class="mt-2 text-4xl font-extrabold tracking-[-0.05em]">{{ number_format($totals['month'], 2) }} ₺</p>
        </section>
        <x-stat-card :label="__('admin.sgk_covered_total')" :value="number_format($totals['sgk'], 2) . ' ₺'" tone="emerald"><x-slot name="icon">{{ \App\Support\Icons::svg('shield', 'w-6 h-6', '1.75') }}</x-slot></x-stat-card>
        <x-stat-card :label="__('admin.patient_paid_total')" :value="number_format($totals['patient'], 2) . ' ₺'"><x-slot name="icon">{{ \App\Support\Icons::svg('card', 'w-6 h-6', '1.75') }}</x-slot></x-stat-card>
    </div>

    <div class="mb-6 flex flex-wrap gap-3">
        <form method="GET" class="flex min-w-0 flex-1 basis-80 gap-3">
            <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('admin.search_patient_placeholder') }}" aria-label="{{ __('admin.search_patient_placeholder') }}" class="hd-input min-w-0 flex-1">
            <button class="hd-btn-primary shrink-0">{{ __('staff.search') }}</button>
        </form>
        <x-export-menu type="payments" />
    </div>

    @if($payments->isEmpty())
        <x-blank icon="card" :message="__('admin.no_results')" />
    @else
        <section class="hd-card space-y-3 p-4 sm:p-6">
            @foreach($payments as $payment)
                @php $patient = $payment->appointment?->patient?->user?->name ?? '—'; $doctor = $payment->appointment?->doctor; @endphp
                <div class="hd-record !flex-col !items-stretch lg:!flex-row lg:!items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <x-avatar :name="$patient" class="h-11 w-11 text-sm" />
                        <div class="min-w-0"><p class="truncate font-semibold text-navy-900">{{ $patient }}</p><p class="truncate text-sm text-slate-500">{{ $doctor?->user?->name ?? '—' }}</p></div>
                    </div>
                    <dl class="grid flex-[2] grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                        @foreach([
                            [__('clinical.sgk_covered_amount'), $payment->sgk_covered_amount > 0 ? number_format($payment->sgk_covered_amount, 2) . ' ₺' : '—', 'text-emerald-700'],
                            [__('clinical.patient_payable_amount'), number_format($payment->patient_payable_amount, 2) . ' ₺', 'text-navy-900'],
                            [__('payment.card_number'), '•••• ' . ($payment->card_last_four ?? '----'), 'text-navy-900'],
                            [__('admin.date_col'), $payment->paid_at?->format('d.m.Y H:i') ?? '—', 'text-navy-900'],
                        ] as [$label, $value, $tone])
                            <div class="min-w-0"><dt class="hd-term truncate" title="{{ $label }}">{{ $label }}</dt><dd class="font-mono-data font-semibold {{ $tone }}">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <span class="font-mono-data text-xl font-bold text-navy-900 lg:w-32 lg:text-end">{{ number_format($payment->amount, 2) }} ₺</span>
                </div>
            @endforeach
        </section>
        <x-pager :paginator="$payments" />
    @endif
</x-app-layout>
