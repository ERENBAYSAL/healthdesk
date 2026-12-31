<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-seo :title="config('app.name', 'HealthDesk')" :noindex="true" />


        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-[#f3f7fd]" x-data="{ mobileOpen: false }">
            @include('layouts.navigation')

            <div x-show="mobileOpen" x-cloak @click="mobileOpen = false" class="lg:hidden fixed inset-0 bg-black/40 z-30"></div>

            <div class="lg:ml-[260px]">
                <header class="hd-topbar sticky top-0 z-20 flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-4 sm:px-8">
                    <button type="button" @click="mobileOpen = ! mobileOpen" class="-ml-1 p-1.5 text-navy-900 lg:hidden" aria-label="{{ __('nav.panel') }}">{{ \App\Support\Icons::svg('menu', 'w-6 h-6', '2') }}</button>

                    <div class="order-last min-w-0 basis-full lg:order-none lg:flex-1 lg:basis-0">
                        @isset($header)
                            {{ $header }}
                        @endisset
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <x-language-menu />
                        <x-theme-toggle />
                        @if(Auth::user()->role !== 'staff')
                            <a href="{{ route('notifications.index') }}" title="{{ __('notifications.title') }}" aria-label="{{ __('notifications.title') }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-navy-900 shadow-sm transition-colors hover:border-slate-300">
                                {{ \App\Support\Icons::svg('bell', 'w-5 h-5', '1.75') }}
                                @if(($unreadNotificationCount ?? 0) > 0)
                                    <span class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full border-2 border-white bg-orange-500"></span>
                                @endif
                            </a>
                        @endif

                        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                            <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="{{ Auth::user()->name }}" class="block rounded-full transition-shadow hover:ring-4 hover:ring-navy-100">
                                <x-avatar :name="Auth::user()->name" :photo="\App\Support\Avatar::photo(Auth::user())" class="h-10 w-10 rounded-full text-sm" />
                            </button>

                            <div x-show="open" x-transition.origin.top.right.duration.150ms style="display: none;" class="absolute right-0 z-50 mt-3 w-64 overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-lift">
                                <div class="flex items-center gap-3 px-4 py-4">
                                    <x-avatar :name="Auth::user()->name" :photo="\App\Support\Avatar::photo(Auth::user())" class="h-12 w-12 rounded-full text-base" />
                                    <p class="min-w-0 truncate text-sm font-semibold text-navy-900">{{ Auth::user()->name }}</p>
                                </div>
                                <div class="border-t border-slate-100 p-1.5">
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-700 transition-colors hover:bg-slate-50">
                                        {{ \App\Support\Icons::svg('user', 'w-5 h-5') }}
                                        {{ __('nav.profile') }}
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm text-red-600 transition-colors hover:bg-red-50">
                                            {{ \App\Support\Icons::svg('logout', 'w-5 h-5') }}
                                            {{ __('nav.logout') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                @php
                    $live = in_array(Auth::user()->role, \App\Support\LiveFeed::ROLES, true) ? \App\Support\LiveFeed::state(Auth::user()) : null;
                    $liveRefresh = request()->routeIs('dashboard', 'admin.dashboard', 'admin.appointments', 'doctor.appointments', 'doctor.calendar', 'staff.home', 'staff.appointments.index');
                @endphp
                <main class="px-5 pb-28 pt-3 sm:px-8" @if($live) data-live="{{ route('live', [], false) }}" data-live-version="{{ $live['version'] }}" data-live-last="{{ $live['last'] }}" @if($liveRefresh) data-live-refresh @endif @endif>
                    @if($actingChild ?? null)
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-orange-50 px-4 py-3 text-sm text-orange-900" role="status">
                            <span class="flex items-center gap-3 font-semibold"><x-avatar :name="$actingChild->user->name" class="h-8 w-8 text-xs" />{{ __('care.acting_for', ['name' => $actingChild->user->name]) }}</span>
                            <a href="{{ route('dashboard', ['profile' => 0]) }}" class="font-semibold underline">{{ __('care.back_to_own') }}</a>
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>
                        <x-ai-assistant-widget />

        @if(session('status') && session('status') !== 'password-updated')
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 4000)"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-4"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-4"
                class="fixed top-6 right-6 z-50 bg-navy-900 text-white px-5 py-3.5 rounded-2xl shadow-lift flex items-center gap-3 max-w-sm"
                style="display:none;"
            >
                <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="text-sm">{{ session('status') }}</span>
                <button @click="show = false" class="ml-auto text-white/60 hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
    </body>
</html>
