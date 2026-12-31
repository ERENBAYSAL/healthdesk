<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.trash_nav') }}</h2>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="hd-card flex flex-col p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('admin.trashed_patients') }}</h3>
            @if($trashedPatients->isEmpty())
                <x-blank icon="users" :message="__('admin.no_trash')" class="flex-1 !border-0 !shadow-none" />
            @else
                <div class="space-y-3">
                    @foreach($trashedPatients as $patient)
                        <div class="hd-record">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :name="$patient->user->name ?? '—'" class="h-11 w-11 text-sm" />
                                <div class="min-w-0"><p class="truncate font-semibold text-navy-900">{{ $patient->user->name ?? '—' }}</p><p class="truncate text-sm text-slate-500">{{ $patient->contactLabel() }}, {{ $patient->deleted_at->format('d.m.Y H:i') }}</p></div>
                            </div>
                            <form method="POST" action="{{ route('admin.patients.restore', $patient->id) }}">
                                @csrf
                                @method('PATCH')
                                <button class="hd-btn-sm hd-btn-sm--confirm">{{ __('admin.restore') }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="hd-card flex flex-col p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('admin.trashed_doctors') }}</h3>
            @if($trashedDoctors->isEmpty())
                <x-blank icon="heart" :message="__('admin.no_trash')" class="flex-1 !border-0 !shadow-none" />
            @else
                <div class="space-y-3">
                    @foreach($trashedDoctors as $doctor)
                        <div class="hd-record">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :name="$doctor->user->name ?? '—'" class="h-11 w-11 text-sm" />
                                <div class="min-w-0"><p class="truncate font-semibold text-navy-900">{{ $doctor->user->name ?? '—' }}</p><p class="truncate text-sm text-slate-500">{{ __('specialties.' . $doctor->specialty) }}, {{ $doctor->deleted_at->format('d.m.Y H:i') }}</p></div>
                            </div>
                            <form method="POST" action="{{ route('admin.doctors.restore', $doctor->id) }}">
                                @csrf
                                @method('PATCH')
                                <button class="hd-btn-sm hd-btn-sm--confirm">{{ __('admin.restore') }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
