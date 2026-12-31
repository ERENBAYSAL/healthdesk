<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('doctor.schedule_title') }}</h2>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">


        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('doctor.add_availability') }}</h3>
            </div>
            <div class="p-8">
                <form method="POST" action="{{ route('doctor.schedule.store') }}">
                    @csrf

                    <div>
                        <label for="day_of_week" class="hd-label">{{ __('doctor.day') }}</label>
                        <select id="day_of_week" name="day_of_week" class="hd-input" required>
                            <option value="1">{{ __('doctor.monday') }}</option>
                            <option value="2">{{ __('doctor.tuesday') }}</option>
                            <option value="3">{{ __('doctor.wednesday') }}</option>
                            <option value="4">{{ __('doctor.thursday') }}</option>
                            <option value="5">{{ __('doctor.friday') }}</option>
                            <option value="6">{{ __('doctor.saturday') }}</option>
                            <option value="0">{{ __('doctor.sunday') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('day_of_week')" class="mt-2" />
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-4">
                        <div>
                            <label for="start_time" class="hd-label">{{ __('doctor.start_time') }}</label>
                            <input id="start_time" class="hd-input" type="time" name="start_time" required>
                        </div>
                        <div>
                            <label for="end_time" class="hd-label">{{ __('doctor.end_time') }}</label>
                            <input id="end_time" class="hd-input" type="time" name="end_time" required>
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('end_time')" class="mt-2" />

                    <div class="flex items-center justify-end mt-8">
                        <button class="hd-btn-primary">{{ __('doctor.add') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('doctor.current_availability') }}</h3>
            </div>
            <div class="p-6">
                @php
                    $days = [__('doctor.sunday'), __('doctor.monday'), __('doctor.tuesday'), __('doctor.wednesday'), __('doctor.thursday'), __('doctor.friday'), __('doctor.saturday')];
                @endphp

                @if($schedules->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('doctor.no_availability') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach($schedules as $schedule)
                            <div class="rounded-2xl border border-slate-200 p-3 flex justify-between items-center">
                                <span class="font-semibold text-navy-900">{{ $days[$schedule->day_of_week] }}</span>
                                <span class="text-gray-600 font-mono-data text-sm">{{ $schedule->start_time }} – {{ $schedule->end_time }}</span>
                                <x-confirm-delete-form action="{{ route('doctor.schedule.destroy', $schedule) }}" :label="__('doctor.delete')" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
