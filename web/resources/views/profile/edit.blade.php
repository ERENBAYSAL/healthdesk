<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('account.title') }}</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('account.account_info') }}</h3>
            </div>
            <div class="p-8">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('account.update_password') }}</h3>
            </div>
            <div class="p-8">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="hd-card">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('account.sessions_title') }}</h3>
            </div>
            <div class="p-8">
                @include('profile.partials.sessions')
            </div>
        </div>

        @if(auth()->user()->role === 'patient')
            <div class="hd-card border-red-200">
                <div class="hd-card-header border-red-200">
                    <h3 class="hd-card-title text-red-700">{{ __('account.delete_account') }}</h3>
                </div>
                <div class="p-8">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
