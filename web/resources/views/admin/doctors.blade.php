<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('admin.doctors') }}</h2>
            <div class="flex items-center gap-3 flex-wrap">
                <x-export-menu type="doctors" />
                <x-doctor-form-modal :trigger-label="__('admin.add_doctor')" trigger-class="hd-btn-primary" />
            </div>
        </div>
    </x-slot>

    <x-flash-errors field="delete" />

    <form method="GET" class="mb-6 flex gap-3">
        <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('admin.search_doctor_placeholder') }}" aria-label="{{ __('admin.search_doctor_placeholder') }}" class="hd-input min-w-0 flex-1">
        <button class="hd-btn-primary shrink-0">{{ __('staff.search') }}</button>
    </form>

    @if($doctors->isEmpty())
        <x-blank icon="heart" :message="__('admin.no_results')" />
    @else
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($doctors as $doctor)
                <article class="group hd-card flex min-w-0 flex-col overflow-hidden">
                    <x-doctor-portrait :doctor="$doctor" class="aspect-square" />
                    <div class="flex flex-1 flex-col gap-1 p-4 sm:p-5">
                        <h3 class="truncate text-lg font-bold text-navy-900">{{ $doctor->user->name }}</h3>
                        <p class="text-sm text-slate-500">{{ __('specialties.' . $doctor->specialty) }}</p>
                        <p class="truncate text-sm text-slate-500">{{ $doctor->user->email }}</p>
                        <div class="mt-auto flex flex-wrap gap-2 pt-3">
                            <x-doctor-form-modal :doctor="$doctor" :trigger-label="__('admin.edit')" />
                            <x-confirm-delete-form action="{{ route('admin.doctors.destroy', $doctor) }}" />
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
