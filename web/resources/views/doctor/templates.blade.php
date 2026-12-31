<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('visit.templates') }}</h2></x-slot>

    <x-form-errors />
    <p class="mb-6 max-w-2xl text-sm text-slate-500">{{ __('visit.templates_desc') }}</p>

    <div class="space-y-6">
        @foreach(['note' => 'doc', 'prescription' => 'pill'] as $type => $icon)
            @php $items = $templates->where('type', $type); @endphp
            <section class="hd-card p-5 sm:p-7" x-data="{ adding: {{ $items->isEmpty() ? 'true' : 'false' }} }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="hd-card-title">{{ __('visit.type_' . $type) }}</h3>
                    <button type="button" x-show="!adding" @click="adding = true" class="hd-btn-secondary">{{ \App\Support\Icons::svg('plus', 'w-5 h-5') }}{{ __('visit.new_template') }}</button>
                </div>
                <div x-show="adding" x-cloak class="mt-5 rounded-2xl bg-slate-50 p-4 sm:p-5"><x-template-form :type="$type" /></div>

                @if($items->isNotEmpty())
                    <div class="hd-fill-grid mt-5">
                        @foreach($items as $template)
                            <article class="rounded-2xl border border-slate-200 p-4" x-data="{ open: false }">
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 text-teal-700">{{ \App\Support\Icons::svg($icon, 'w-5 h-5', '1.75') }}</span>
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p class="font-semibold text-navy-900">{{ $template->name }}</p>
                                        <p class="mt-1 text-slate-500">{{ $type === 'note' ? $template->content['diagnosis'] : collect($template->content['medicines'])->pluck('name')->implode(', ') }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 flex gap-2">
                                    <button type="button" class="hd-btn-sm hd-btn-sm--neutral" @click="open = !open">{{ __('care.edit') }}</button>
                                    <x-confirm-action :action="route('doctor.templates.destroy', $template)" method="DELETE" :label="__('care.delete')" :title="__('visit.delete_template')">{{ $template->name }}</x-confirm-action>
                                </div>
                                <div x-show="open" x-cloak class="mt-4 border-t border-slate-100 pt-4"><x-template-form :type="$type" :template="$template" /></div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</x-app-layout>
