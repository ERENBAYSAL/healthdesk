<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('notifications.title') }}</h2>
    </x-slot>

    <div>
        <div class="hd-card">
            <div class="p-6">
                @if($notifications->isEmpty())
                    <x-blank icon="bell" :message="__('notifications.none')" class="!border-0 !shadow-none" />
                @else
                    <div class="space-y-3">
                        @foreach($notifications as $notification)
                            @php
                                $data = $notification->data;
                                $type = $data['type'] ?? '';
                                $isNew = in_array($notification->id, $unreadIds, true);
                                $params = $data['params'] ?? [];
                                if (isset($params['category_key'])) {
                                    $categoryKey = 'triage.categories.' . $params['category_key'] . '.label';
                                    $params['category'] = \Illuminate\Support\Facades\Lang::has($categoryKey) ? __($categoryKey) : '—';
                                }
                                $message = \Illuminate\Support\Facades\Lang::has('notifications.' . $type)
                                    ? __('notifications.' . $type, $params)
                                    : __('notifications.unknown');
                                $url = $data['url'] ?? null;
                            @endphp
                            @php
                                [$iconName, $tone] = match (true) {
                                    str_contains($type, 'invoice') || str_contains($type, 'payment') => ['card', 'bg-amber-50 text-amber-700'],
                                    str_contains($type, 'triage') => ['sparkle', 'bg-red-50 text-red-700'],
                                    str_contains($type, 'lab') || str_contains($type, 'prescription') => ['doc', 'bg-emerald-50 text-emerald-700'],
                                    str_contains($type, 'appointment') || str_contains($type, 'waitlist') => ['calendar', 'bg-teal-50 text-teal-700'],
                                    default => ['bell', 'bg-sky-50 text-sky-700'],
                                };
                            @endphp
                            <div class="flex items-center justify-between gap-4 rounded-2xl border p-4 {{ $isNew ? 'border-teal-200 bg-teal-50' : 'border-slate-200' }}">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-base [overflow-wrap:anywhere] {{ $isNew ? 'font-semibold' : '' }} text-navy-900">{{ $message }}</p>
                                    <p class="text-xs text-gray-400 font-mono-data mt-1">{{ $notification->created_at->format('d.m.Y H:i') }}</p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    @if($isNew)
                                        <span class="hd-badge hd-badge--confirmed">{{ __('notifications.new_badge') }}</span>
                                    @endif
                                    @if(is_string($url) && str_starts_with($url, '/'))
                                        <a href="{{ $url }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('notifications.open') }}</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <x-pager :paginator="$notifications" />
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
