<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('triage.title') }}</h2>
    </x-slot>

    @include('triage._progress', ['step' => 1])

    <div class="mt-6 flex flex-col gap-4 rounded-3xl border border-red-200 bg-red-50 p-5 text-red-900 sm:flex-row sm:items-center sm:p-6" role="note">
        <p class="flex-1 text-sm leading-relaxed">{{ __('care.triage_emergency') }}</p>
        <a href="tel:112" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-red-600 px-6 py-3 font-display text-xl font-extrabold text-white hover:bg-red-700">{{ \App\Support\Icons::svg('phone', 'w-5 h-5', '2') }}112</a>
    </div>

    <h3 class="mt-8 font-display text-2xl font-extrabold tracking-tight text-navy-900">{{ __('triage.category_question') }}</h3>
    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('care.triage_intro') }}</p>

    <form method="POST" action="{{ route('triage.setCategory') }}" class="mt-6 grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 lg:grid-cols-3">
        @csrf
        @foreach($categories as $key => $category)
            @php $image = \App\Support\Illustrations::specialty($key === 'abdomen' ? 'Gastroenteroloji' : $category['default']); @endphp
            <button name="category" value="{{ $key }}" class="hd-card group flex items-center gap-4 p-4 text-start transition-colors last:min-[420px]:max-lg:col-span-2 hover:border-teal-400 sm:p-5">
                @if($image)<img src="{{ $image }}" alt="" class="h-16 w-16 shrink-0 rounded-2xl object-cover sm:h-20 sm:w-20">@endif
                <span class="min-w-0 flex-1 font-semibold leading-snug text-navy-900">{{ $category['label'] }}</span>
                <span class="shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-teal-700">{{ \App\Support\Icons::svg('arrow', 'w-5 h-5', '2') }}</span>
            </button>
        @endforeach
    </form>
</x-app-layout>
