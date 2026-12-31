@php $icons = ['scheduler' => 'clock', 'queue' => 'list', 'backup' => 'copy', 'database' => 'chart']; @endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('system.title') }}</h2>
            <form method="POST" action="{{ route('admin.system.backup') }}">@csrf<button class="hd-btn-secondary">{{ \App\Support\Icons::svg('copy', 'w-5 h-5', '1.75') }} {{ __('system.backup_now') }}</button></form>
        </div>
    </x-slot>

    <section class="hd-passport p-6 sm:p-8">
        <h3 class="flex items-center gap-4 text-3xl font-extrabold leading-tight tracking-[-0.045em] sm:text-4xl">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15">{{ \App\Support\Icons::svg($healthy ? 'check' : 'alert', 'w-8 h-8', '2') }}</span>
            {{ __($healthy ? 'system.all_good' : 'system.needs_care') }}
        </h3>
        <dl class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($checks as $key => $check)
                <div class="rounded-2xl p-5 {{ $check['ok'] ? 'bg-white/10' : 'bg-orange-700' }}">
                    <dt class="flex items-center gap-2 text-sm text-white/80">{{ \App\Support\Icons::svg($icons[$key], 'w-4 h-4', '2') }}{{ __('system.' . $key) }}</dt>
                    <dd class="mt-2 font-semibold leading-snug">{{ $check['text'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="hd-card mt-6 p-5 sm:p-7">
        <h3 class="hd-card-title mb-5">{{ __('system.errors') }}</h3>
        @forelse($errors as $error)
            <article class="hd-record mb-3 last:mb-0">
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-navy-900">{{ $error->type }}</p>
                    <p class="break-words text-sm text-slate-600">{{ $error->message }}</p>
                    <p class="mt-1.5 break-all text-sm text-slate-500">{{ $error->place }}@if($error->route), /{{ ltrim($error->route, '/') }}@endif</p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-3 text-sm text-slate-500">
                    <span><strong class="text-navy-900">{{ __('system.error_count', ['count' => $error->count]) }}</strong><br>{{ __('system.error_last', ['time' => $error->last_seen_at->diffForHumans()]) }}</span>
                    <form method="POST" action="{{ route('admin.system.resolve', $error) }}">@csrf @method('PATCH')<button class="hd-btn-sm hd-btn-sm--success">{{ __('system.error_resolve') }}</button></form>
                </div>
            </article>
        @empty
            <p class="flex items-center gap-3 rounded-2xl bg-emerald-50 p-5 font-semibold text-emerald-800">{{ \App\Support\Icons::svg('check', 'w-5 h-5', '2.2') }}{{ __('system.errors_none') }}</p>
        @endforelse
        <x-pager :paginator="$errors" />
    </section>
</x-app-layout>
