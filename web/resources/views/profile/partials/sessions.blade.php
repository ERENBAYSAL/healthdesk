@php $devices = \App\Support\Devices::for(request()); @endphp

<p class="mb-5 text-sm leading-relaxed text-slate-500">{{ __('account.sessions_desc') }}</p>
<ul class="-me-2 max-h-[26rem] space-y-3 overflow-y-auto pe-2">
    @foreach($devices as $device)
        <li class="flex flex-wrap items-center gap-4 rounded-2xl bg-slate-50 p-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700">{{ \App\Support\Icons::svg($device['app'] ? 'phone' : 'screen', 'w-5 h-5', '1.75') }}</span>
            <span class="min-w-[11rem] flex-1">
                <strong class="block truncate text-navy-900">{{ $device['name'] }}</strong>
                <span class="block text-sm text-slate-500">{{ implode(', ', array_filter([$device['ip'], $device['at']?->diffForHumans()])) }}</span>
            </span>
            @if($device['current'])
                <span class="hd-badge hd-badge--completed ms-[3.75rem] sm:ms-0">{{ __('account.session_current') }}</span>
            @else
                <form method="POST" action="{{ route('sessions.destroy', $device['key']) }}" class="ms-[3.75rem] sm:ms-0">@csrf @method('DELETE')<button class="hd-btn-sm hd-btn-sm--danger">{{ __('account.session_close') }}</button></form>
            @endif
        </li>
    @endforeach
</ul>
@if($devices->where('current', false)->isNotEmpty())
    <form method="POST" action="{{ route('sessions.destroy-others') }}" class="mt-5">@csrf @method('DELETE')<button class="hd-btn-secondary">{{ __('account.session_close_others') }}</button></form>
@endif
