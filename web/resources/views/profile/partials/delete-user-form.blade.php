<section class="space-y-4">
    <p class="text-sm text-gray-600">
        {{ __('account.delete_warning') }}
    </p>

    <button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-xl text-sm font-semibold px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white transition-colors"
    >{{ __('account.delete_account') }}</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="hd-page-title text-xl">
                {{ __('account.delete_confirm_title') }}
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                {{ __('account.delete_confirm_desc') }}
            </p>

            <div class="mt-6">
                <label for="password" class="sr-only">{{ __('account.password') }}</label>
                <input id="password" name="password" type="password" class="hd-input" placeholder="{{ __('account.password') }}">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="hd-btn-secondary">
                    {{ __('account.cancel') }}
                </button>

                <button class="rounded-xl text-sm font-semibold px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white transition-colors">
                    {{ __('account.delete_account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
