<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('doctor.calendar_title') }}</h2>
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('doctor.calendar', ['week' => $weekStart->copy()->subWeek()->format('Y-m-d')]) }}" class="hd-btn-sm hd-btn-sm--neutral">&larr; {{ __('doctor.prev_week') }}</a>
                <a href="{{ route('doctor.calendar') }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('doctor.this_week') }}</a>
                <a href="{{ route('doctor.calendar', ['week' => $weekStart->copy()->addWeek()->format('Y-m-d')]) }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('doctor.next_week') }} &rarr;</a>
            </div>
        </div>
    </x-slot>

    <p class="mb-6 text-sm text-gray-500 font-mono-data">{{ $weekStart->format('d.m.Y') }} — {{ $weekEnd->format('d.m.Y') }}</p>

    <div class="hd-card p-6 mb-6">
        <p class="hd-eyebrow mb-4">{{ __('doctor.today_agenda_title') }}</p>
        @if($todayAgenda->isEmpty())
            <p class="text-sm text-gray-500">{{ __('doctor.no_agenda') }}</p>
        @else
            <div class="space-y-2">
                @foreach($todayAgenda as $appointment)
                    <a href="{{ route('doctor.patient-history', $appointment->patient) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 p-3 transition-colors hover:border-teal-300">
                        <div class="flex items-center gap-3">
                            <span class="font-mono-data text-sm font-semibold text-navy-900">{{ $appointment->scheduled_at->format('H:i') }}</span>
                            <x-avatar :name="$appointment->patient->user->name" class="h-9 w-9 text-xs" />
                            <span class="text-sm font-semibold text-navy-900">{{ $appointment->patient->user->name }}</span>
                        </div>
                        <span class="hd-badge hd-badge--{{ $appointment->status }}">{{ __('status.' . $appointment->status) }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @php
        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
        @foreach($days as $day)
            @php
                $dayAppointments = $appointments->get($day->format('Y-m-d'), collect());
                $isToday = $day->isToday();
            @endphp
            <div class="hd-card overflow-hidden {{ $isToday ? 'ring-2 ring-teal-500' : '' }}">
                <div class="px-3 py-2 {{ $isToday ? 'bg-teal-50' : 'bg-slate-50' }} flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">{{ $day->translatedFormat('D') }}</p>
                        <p class="font-mono-data text-sm font-semibold text-navy-900">{{ $day->format('d.m') }}</p>
                    </div>
                    @if($dayAppointments->isNotEmpty())
                        <span class="hd-badge hd-badge--confirmed">{{ $dayAppointments->count() }}</span>
                    @endif
                </div>
                <div class="p-2 space-y-2 min-h-[64px] md:min-h-[340px]">
                    @forelse($dayAppointments as $appointment)
                        <a href="{{ route('doctor.patient-history', $appointment->patient) }}" class="hd-slot hd-slot--{{ $appointment->status }}">
                            <div>
                                <p class="text-xs font-semibold text-navy-900 truncate">{{ $appointment->patient->user->name }}</p>
                                <p class="text-xs text-gray-500 font-mono-data">{{ $appointment->scheduled_at->format('H:i') }}</p>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-gray-300 text-center pt-4">—</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-app-layout>
