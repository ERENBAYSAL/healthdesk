<div class="hd-card px-6 py-12 text-center">
    <span class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-teal-50 text-teal-700">
        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
    </span>
    <p class="text-lg font-bold text-navy-900">{{ $search !== '' ? __('doctors.no_results_for', ['search' => $search]) : __('doctors.no_results') }}</p>
    <p class="mt-2 text-sm text-slate-500">{{ __('doctors.no_results_hint') }}</p>
    <a href="{{ route('doctors.index') }}" class="hd-btn-secondary mt-6">{{ __('doctors.show_all') }}</a>
</div>
