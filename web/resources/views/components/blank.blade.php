@props(['icon', 'message'])

{{-- Bos liste: sayfa bos durmasin diye simge ve kisa aciklama --}}
<div {{ $attributes->merge(['class' => 'hd-card flex min-h-[260px] flex-col items-center justify-center gap-5 p-8 text-center']) }}>
    <span class="flex h-20 w-20 items-center justify-center rounded-[26px] bg-teal-50 text-teal-700">{{ \App\Support\Icons::svg($icon, 'w-9 h-9', '1.6') }}</span>
    <p class="max-w-md text-lg font-bold tracking-[-0.03em] text-navy-900">{{ $message }}</p>
    {{ $slot }}
</div>
