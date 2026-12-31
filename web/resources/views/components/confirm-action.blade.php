@props(['action', 'method' => 'PATCH', 'label', 'title', 'message' => null, 'fields' => [], 'trigger' => 'hd-btn-sm hd-btn-sm--danger', 'danger' => true])

{{-- Geri alinamayan islemler icin Evet / Hayir penceresi. Escape, arka plan ve Hayir islemi yapmadan kapatir. --}}
<div x-data="{ open: false }" class="inline-block">
    <button type="button" @click="open = true; $nextTick(() => $refs.no.focus())" class="{{ $trigger }}">{{ $label }}</button>

    <template x-teleport="body">
        <div x-show="open" x-cloak style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="alertdialog" aria-modal="true" @keydown.escape.window="open = false">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="open = false"></div>

            <div x-show="open" x-transition.scale.95.duration.150ms class="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-lift">
                <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl {{ $danger ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-700' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                </span>
                <h3 class="text-lg font-bold leading-snug text-navy-900">{{ $title }}</h3>
                @if(trim($slot) !== '')
                    <div class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-navy-900">{{ $slot }}</div>
                @endif
                @if($message)
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ $message }}</p>
                @endif

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <button type="button" x-ref="no" @click="open = false" class="hd-btn-secondary w-full">{{ __('ui.no') }}</button>
                    <form method="POST" action="{{ $action }}">
                        @csrf
                        @method($method)
                        @foreach($fields as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition-colors {{ $danger ? 'bg-red-600 hover:bg-red-700' : 'bg-teal-600 hover:bg-teal-700' }}">{{ __('ui.yes') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
