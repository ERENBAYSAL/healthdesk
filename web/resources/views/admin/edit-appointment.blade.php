<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.edit_appointment') }}</h2>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="hd-card p-8">
            <div class="mb-6 pb-6 border-b border-gray-100 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-slate-500 mb-1">{{ __('admin.patient_col') }}</p>
                    <p class="font-semibold text-navy-900">{{ $appointment->patient->user->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 mb-1">{{ __('admin.doctor_col') }}</p>
                    <p class="font-semibold text-navy-900">{{ $appointment->doctor->user->name }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.appointments.update', $appointment) }}">
                @csrf
                @method('PATCH')

                <div>
                    <label for="scheduled_at" class="hd-label">{{ __('admin.date_col') }}</label>
                    <input id="scheduled_at" class="hd-input" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $appointment->scheduled_at->format('Y-m-d\TH:i')) }}" required>
                    <x-input-error :messages="$errors->get('scheduled_at')" class="mt-2" />
                </div>

                <div class="mt-5">
                    <label for="status" class="hd-label">{{ __('admin.status_col') }}</label>
                    <select id="status" name="status" class="hd-input">
                        <option value="pending" {{ old('status', $appointment->status) == 'pending' ? 'selected' : '' }}>{{ __('status.pending') }}</option>
                        <option value="confirmed" {{ old('status', $appointment->status) == 'confirmed' ? 'selected' : '' }}>{{ __('status.confirmed') }}</option>
                        <option value="completed" {{ old('status', $appointment->status) == 'completed' ? 'selected' : '' }}>{{ __('status.completed') }}</option>
                        <option value="cancelled" {{ old('status', $appointment->status) == 'cancelled' ? 'selected' : '' }}>{{ __('status.cancelled') }}</option>
                        <option value="no_show" {{ old('status', $appointment->status) == 'no_show' ? 'selected' : '' }}>{{ __('status.no_show') }}</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end mt-8">
                    <button class="hd-btn-primary">{{ __('admin.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
