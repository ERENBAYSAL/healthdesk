@props(['patient'])

<article class="hd-card flex flex-col gap-5 p-5">
    <div class="flex items-center gap-4">
        <x-avatar :name="$patient->user->name" class="h-14 w-14 text-base" />
        <div class="min-w-0 flex-1">
            <p class="truncate font-bold text-navy-900">{{ $patient->user->name }}</p>
            <p class="truncate text-sm text-slate-500">{{ $patient->contactLabel() }}</p>
        </div>
        @if($patient->has_sgk)<span class="hd-badge hd-badge--completed">SGK</span>@endif
    </div>
    <dl class="grid grid-cols-2 gap-4 text-sm">
        @foreach([
            [__('admin.tc_no'), $patient->tc_no, 'text-navy-900'],
            [__('admin.phone'), $patient->phone, 'text-navy-900'],
            [__('visit.last_visit'), $patient->last_visit ? \Carbon\Carbon::parse($patient->last_visit)->format('d.m.Y') : __('visit.none_yet'), 'text-navy-900'],
            [__('visit.next_visit'), $patient->next_visit ? \Carbon\Carbon::parse($patient->next_visit)->format('d.m.Y H:i') : __('visit.none_yet'), $patient->next_visit ? 'text-teal-700' : 'text-navy-900'],
        ] as [$label, $value, $tone])
            <div class="min-w-0"><dt class="hd-term">{{ $label }}</dt><dd class="truncate font-mono-data font-semibold {{ $tone }}">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <div class="mt-auto flex flex-wrap gap-3">{{ $slot }}</div>
</article>
