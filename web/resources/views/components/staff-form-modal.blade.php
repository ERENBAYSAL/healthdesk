@props(['member' => null, 'triggerLabel', 'triggerClass' => 'hd-btn-primary'])

@php
    $formKey = $member ? 'edit_staff_' . $member->id : 'create_staff';
    $isActive = old('form_key') === $formKey;
@endphp

<div x-data="{ open: {{ $isActive ? 'true' : 'false' }} }" class="inline-block">
    <button type="button" @click="open = true" class="{{ $triggerClass }}">{{ $triggerLabel }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 480px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <button type="button" @click="open = false" class="absolute top-4 right-4 text-gray-300 hover:text-gray-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <h3 class="font-display text-xl text-navy-900 mb-6">{{ $member ? __('staff.edit') : __('staff.add') }}</h3>

                <form method="POST" action="{{ $member ? route('admin.staff.update', $member) : route('admin.staff.store') }}">
                    @csrf
                    @if($member) @method('PATCH') @endif
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label class="hd-label">{{ __('admin.full_name') }}</label>
                        <input class="hd-input" type="text" name="name" value="{{ $isActive ? old('name') : $member?->name }}" required>
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('admin.email') }}</label>
                        <input class="hd-input" type="email" name="email" value="{{ $isActive ? old('email') : $member?->email }}" required>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        @php($passwordField = $member ? 'new_password' : 'password')
                        <label class="hd-label">{{ $member ? __('admin.new_password') : __('auth.password') }}</label>
                        <input class="hd-input" type="password" name="{{ $passwordField }}" autocomplete="new-password" @required(! $member)>
                        <p class="mt-2 text-xs text-gray-400">{{ $member ? __('admin.new_password_hint') . ' ' : '' }}{{ __('auth.password_hint') }}</p>
                        <x-input-error :messages="$errors->get($passwordField)" class="mt-2" />
                    </div>

                    <div class="mt-8">
                        <button type="submit" class="hd-btn-primary w-full">{{ $member ? __('admin.save_changes') : __('staff.add') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
