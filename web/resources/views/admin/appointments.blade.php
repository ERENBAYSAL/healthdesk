<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.all_appointments') }}</h2>
    </x-slot>



    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <form method="GET" class="flex grow basis-[520px] flex-wrap gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.search_appointment_placeholder') }}" class="hd-input max-w-[210px]">
            <select name="status" data-auto-submit class="hd-input max-w-[180px]">
                <option value="">{{ __('admin.all_statuses') }}</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('status.pending') }}</option>
                <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>{{ __('status.confirmed') }}</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>{{ __('status.completed') }}</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>{{ __('status.cancelled') }}</option>
                <option value="no_show" {{ request('status') == 'no_show' ? 'selected' : '' }}>{{ __('status.no_show') }}</option>
            </select>
            <button class="hd-btn-secondary">{{ __('admin.filter') }}</button>
        </form>
        <x-export-menu type="appointments" />
    </div>

    <div class="hd-card">
        <div class="p-6">
            @if($appointments->isEmpty())
                <p class="text-gray-500 text-sm">{{ __('admin.no_results') }}</p>
            @else
                <div class="overflow-x-auto">
                <table class="hd-table hd-table--cards w-full">
                    <thead>
                        <tr>
                            <th>{{ __('admin.patient_col') }}</th>
                            <th>{{ __('admin.doctor_col') }}</th>
                            <th>{{ __('admin.date_col') }}</th>
                            <th>{{ __('admin.status_col') }}</th>
                            <th>{{ __('admin.invoice_col') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($appointments as $appointment)
                            <tr>
                                <td data-label="{{ __('admin.patient_col') }}"><span class="flex items-center gap-3"><x-avatar :name="$appointment->patient->user->name" class="h-10 w-10 text-xs" /><span class="font-semibold text-navy-900">{{ $appointment->patient->user->name }}</span></span></td>
                                <td data-label="{{ __('admin.doctor_col') }}"><span class="flex items-center gap-3"><x-avatar :name="$appointment->doctor->user->name" :photo="$appointment->doctor->photo_url" class="h-10 w-10 text-xs" />{{ $appointment->doctor->user->name }}</span></td>
                                <td data-label="{{ __('admin.date_col') }}" class="text-gray-500 font-mono-data">{{ $appointment->scheduled_at->format('d.m.Y H:i') }}</td>
                                <td data-label="{{ __('admin.status_col') }}">
                                    <span class="hd-badge hd-badge--{{ $appointment->status }}">{{ __('status.' . $appointment->status) }}</span>
                                </td>
                                <td data-label="{{ __('admin.invoice_col') }}">
                                    @if($appointment->invoice)
                                        @if($appointment->invoice->status === 'paid')
                                            <span class="hd-badge hd-badge--completed">{{ __('admin.paid') }}</span>
                                        @else
                                            <form method="POST" action="{{ route('admin.invoices.markPaid', $appointment->invoice) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="hd-btn-sm hd-btn-sm--confirm">{{ __('admin.mark_as_paid') }}</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-400">{{ __('admin.no_invoice') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.appointments.edit', $appointment) }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('admin.edit') }}</a>
                                        <x-confirm-delete-form action="{{ route('admin.appointments.destroy', $appointment) }}" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
                <x-pager :paginator="$appointments" />
            @endif
        </div>
    </div>
</x-app-layout>
