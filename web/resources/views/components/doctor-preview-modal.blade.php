@props(['doctor', 'bookRoute', 'bookLabel'])

<div x-data="{ open: false }" class="w-full">
    <button type="button" @click="open = true" class="w-full text-start cursor-pointer">
        {{ $slot }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4" @keydown.escape.window="open = false">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="open = false"></div>

            <div class="relative bg-white rounded-3xl shadow-lift w-full overflow-hidden flex flex-col"
                 style="max-width: 440px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <button type="button" @click="open = false" class="absolute top-4 end-4 z-10 h-9 w-9 rounded-full bg-black/30 text-white backdrop-blur flex items-center justify-center hover:bg-black/50 transition-colors" aria-label="Close">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                {{-- Yuz ve omuzlar gorunsun diye isim fotografin ustune degil altina yazilir. --}}
                <x-doctor-portrait :doctor="$doctor" class="aspect-[1/1] max-h-[56vh] w-full shrink-0" />

                <div class="overflow-y-auto p-6 text-start">
                    <h3 class="text-3xl font-bold leading-tight tracking-[-0.045em] text-navy-900">{{ $doctor->user->name }}</h3>
                    <p class="mb-5 mt-1 text-teal-700">{{ __('specialties.' . $doctor->specialty) }}</p>
                    <p class="hd-eyebrow mb-2">{{ __('doctor.bio') }}</p>
                    <p class="text-sm text-slate-700 leading-relaxed mb-6">{{ $doctor->bio ?: __('patient.not_provided') }}</p>

                    <a href="{{ $bookRoute }}" class="hd-btn-primary w-full">{{ $bookLabel }}</a>
                </div>
            </div>
        </div>
    </template>
</div>
