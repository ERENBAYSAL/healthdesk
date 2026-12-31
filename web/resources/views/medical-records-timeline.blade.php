<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('records.title') }}</h2>
    </x-slot>

    <div class="space-y-6">
        <a href="{{ route('medical-records') }}" class="hd-btn-secondary">{{ \App\Support\Icons::svg('doc', 'w-5 h-5') }}{{ __('records.title') }}</a>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('records.timeline_title') }}</h3>
            </div>
            <div class="p-6">
                @if($events->isEmpty())
                    <p class="text-gray-500 text-sm">{{ __('records.timeline_empty') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach($events as $event)
                            @php
                                [$iconName, $tone] = match ($event['type']) {
                                    'lab' => ['flask', 'bg-emerald-50 text-emerald-700'],
                                    'invoice' => ['card', 'bg-amber-50 text-amber-700'],
                                    'prescription' => ['pill', 'bg-teal-50 text-teal-700'],
                                    default => ['calendar', 'bg-sky-50 text-sky-700'],
                                };
                            @endphp
                            <div class="flex gap-4 rounded-2xl border border-slate-200 p-4">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                                <div class="flex min-w-0 flex-1 items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-slate-500">{{ __('records.timeline_' . $event['type']) }}</p>
                                        <p class="font-semibold text-navy-900 mt-0.5">{{ $event['title'] }}</p>
                                        @if($event['subtitle'])
                                            <p class="text-sm text-gray-500">{{ $event['subtitle'] }}</p>
                                        @endif
                                        @if($event['link'])
                                            <a href="{{ $event['link']['url'] }}" @if($event['type'] === 'lab') target="_blank" @endif class="text-xs text-navy-700 underline mt-2 inline-block">{{ $event['link']['label'] }}</a>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-xs text-gray-500 font-mono-data">{{ $event['at']->format($event['date_format']) }}</p>
                                        @if($event['value'])
                                            <p class="text-sm font-semibold text-navy-900 mt-1">{{ $event['value'] }}</p>
                                        @endif
                                        @if($event['badge'])
                                            <span class="hd-badge {{ $event['badge']['class'] }} mt-1">{{ $event['badge']['label'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($last > 1)
                        <div class="flex items-center justify-between mt-6">
                            @if($page > 1)
                                <a href="{{ route('medical-records.timeline', ['page' => $page - 1]) }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('records.timeline_newer') }}</a>
                            @else
                                <span></span>
                            @endif
                            <span class="text-xs text-gray-400 font-mono-data">{{ $page }} / {{ $last }}</span>
                            @if($page < $last)
                                <a href="{{ route('medical-records.timeline', ['page' => $page + 1]) }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('records.timeline_older') }}</a>
                            @else
                                <span></span>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
