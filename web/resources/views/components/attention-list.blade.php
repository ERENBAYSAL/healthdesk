@props(['rows'])

<div class="hd-fill-grid">
    @foreach($rows as $row)
        <a href="{{ route('doctor.patient-history', $row['patient']) }}" class="flex items-center gap-4 rounded-2xl border p-4 transition-colors {{ $row['urgent'] ? 'border-red-200 bg-red-50' : 'border-slate-200 hover:border-teal-300' }}">
            <x-avatar :name="$row['patient']->user->name" class="h-12 w-12 text-sm" />
            <span class="min-w-0 flex-1">
                <span class="block font-semibold text-navy-900">{{ $row['patient']->user->name }}</span>
                <span class="block text-xs text-slate-500">{{ __('care.type_' . $row['measurement']->type) }}@if($row['measurement']->context), {{ __('care.' . $row['measurement']->context) }}@endif, {{ $row['measurement']->measured_at->format('d.m.Y') }}</span>
            </span>
            <span class="text-end">
                <span class="block font-display text-lg font-extrabold text-navy-900">{{ $row['measurement']->label() }}</span>
                <span class="text-xs font-semibold {{ $row['urgent'] ? 'text-red-700' : 'text-orange-800' }}">{{ __($row['urgent'] ? 'visit.urgent' : 'visit.' . $row['direction']) }}</span>
            </span>
        </a>
    @endforeach
</div>
