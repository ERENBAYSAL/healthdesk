@props(['doctor', 'bookRoute', 'waitlist' => false])

<div class="group flex min-w-0 flex-col">
    <x-doctor-preview-modal :doctor="$doctor" :book-route="$bookRoute" :book-label="__('doctors.book_appointment')">
        <span class="relative block overflow-hidden rounded-[28px]">
            <x-doctor-portrait :doctor="$doctor" class="aspect-[4/5]" />
            <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#051642e0] to-transparent px-4 pb-4 pt-20 text-white sm:px-5 sm:pb-5">
                <span class="block text-lg font-bold leading-tight tracking-[-0.03em] sm:text-xl">{{ $doctor->user->name }}</span>
                <span class="mt-0.5 block text-sm text-[#dbe7ff]">{{ __('specialties.' . $doctor->specialty) }}</span>
            </span>
        </span>
    </x-doctor-preview-modal>

    <a href="{{ $bookRoute }}" class="hd-btn-primary mt-3 w-full">{{ __('doctors.book_appointment') }}</a>
    @if($waitlist)
        <form method="POST" action="{{ route('waitlist.join', $doctor) }}" class="mt-2 mb-3">
            @csrf
            <button class="w-full py-1 text-center text-sm font-medium text-teal-700 hover:underline">{{ __('waitlist.join_button') }}</button>
        </form>
    @endif
</div>
