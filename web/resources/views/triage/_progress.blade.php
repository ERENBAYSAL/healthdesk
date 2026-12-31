{{-- Uc adimin neresinde olundugu --}}
<div class="flex gap-2" role="progressbar" aria-valuemin="1" aria-valuemax="3" aria-valuenow="{{ $step }}" aria-label="{{ __('triage.step') }} {{ $step }} / 3">
    @for($i = 1; $i <= 3; $i++)
        <span class="h-1.5 flex-1 rounded-full {{ $i <= $step ? 'bg-teal-600' : 'bg-slate-200' }}"></span>
    @endfor
</div>
<p class="mt-2 text-xs font-medium text-slate-500">{{ __('triage.step') }} {{ $step }} / 3</p>
