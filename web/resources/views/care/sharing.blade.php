<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('care.sharing_title') }}</h2></x-slot>

    <p class="mb-6 max-w-2xl text-sm text-slate-500">{{ __('care.sharing_desc') }}</p>

    <div class="space-y-6">
        <section class="hd-card divide-y divide-slate-100 px-5 sm:px-6">
            @forelse($doctors as $row)
                <div class="flex items-center gap-4 py-4">
                    <x-avatar :name="$row['doctor']->user->name" :photo="$row['doctor']->photo_url" class="h-12 w-12 text-sm" />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-navy-900">{{ $row['doctor']->user->name }}</p>
                        <p class="text-sm {{ $row['allowed'] ? 'text-teal-700' : 'text-slate-500' }}">{{ __($row['allowed'] ? 'care.sees_all' : 'care.sees_own') }}</p>
                    </div>
                    <x-switch-form :action="route('sharing.update', $row['doctor'])" :on="$row['allowed']" :label="$row['doctor']->user->name . ': ' . __('care.sees_all')" />
                </div>
            @empty
                <p class="py-6 text-sm text-slate-500">{{ __('care.no_doctors') }}</p>
            @endforelse
            <div class="flex items-center gap-4 py-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500">{{ \App\Support\Icons::svg('users', 'w-5 h-5') }}</span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-navy-900">{{ __('care.new_doctors') }}</p>
                    <p class="text-sm text-slate-500">{{ __('care.new_doctors_desc') }}</p>
                </div>
                <x-switch-form :action="route('sharing.default')" :on="$patient->share_by_default" :label="__('care.new_doctors') . ': ' . __('care.sees_all')" />
            </div>
        </section>

        <aside class="grid gap-6 text-sm leading-relaxed text-slate-600 md:grid-cols-2">
            <p class="hd-card p-5 sm:p-6">{{ __('care.sharing_hides') }}</p>
            <p class="hd-card p-5 sm:p-6">{{ __('care.sharing_always') }}</p>
        </aside>
    </div>
</x-app-layout>
