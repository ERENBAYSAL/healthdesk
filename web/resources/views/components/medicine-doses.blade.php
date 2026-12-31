@props(['doses'])

{{-- Bugunun ilac saatleri; tek dokunusla alindi isaretlenir. --}}
<ul class="space-y-2">
    @foreach($doses as $dose)
        <li class="flex items-center gap-3 rounded-2xl border border-slate-200 p-3 {{ $dose['taken'] ? 'bg-slate-50' : '' }}">
            <span class="font-mono-data w-12 shrink-0 text-sm font-semibold {{ $dose['late'] ? 'text-orange-800' : 'text-teal-700' }}">{{ $dose['due']->format('H:i') }}</span>
            <span class="min-w-0 flex-1 text-sm">
                <span class="block font-semibold leading-snug text-navy-900">{{ $dose['plan']->name }}</span>
                @if($dose['late'])<span class="text-xs font-medium text-orange-800">{{ __('care.late') }}</span>
                @elseif($dose['plan']->dosage)<span class="block text-xs text-slate-500">{{ $dose['plan']->dosage }}</span>@endif
            </span>
            <form method="POST" action="{{ route('medications.take', $dose['plan']) }}" class="shrink-0">
                @csrf @method('PATCH')
                <input type="hidden" name="time" value="{{ $dose['due']->format('H:i') }}">
                <input type="hidden" name="taken" value="{{ $dose['taken'] ? 0 : 1 }}">
                @if($dose['taken'])
                    <button class="inline-flex items-center gap-1.5 rounded-xl px-2 py-1.5 text-xs font-semibold text-emerald-700 hover:underline" title="{{ __('care.undo') }}">{{ \App\Support\Icons::svg('check', 'w-4 h-4', '2.5') }}{{ __('care.taken') }}</button>
                @else
                    <button class="hd-btn-sm hd-btn-sm--success">{{ __('care.take') }}</button>
                @endif
            </form>
        </li>
    @endforeach
</ul>
