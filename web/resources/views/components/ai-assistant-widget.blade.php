<div
    x-data="assistant({{ Js::from(['url' => route('assistant'), 'greeting' => __('assistant.greeting'), 'starters' => $starters, 'error' => __('ui.asst_error')]) }})"
    @keydown.escape.window="open = false"
    class="fixed bottom-6 right-6 z-50"
>
    <button type="button" @click="toggle()" :aria-expanded="open" aria-label="{{ __('ui.asst_open') }}"
        style="background: linear-gradient(135deg, #2b76f5, #0a3aa8);"
        class="flex h-14 w-14 items-center justify-center rounded-full text-white shadow-lift transition-transform hover:-translate-y-0.5">
        <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
        <span x-show="open" x-cloak>{{ \App\Support\Icons::svg('close', 'w-6 h-6', '2') }}</span>
    </button>

    <div x-show="open" x-cloak x-transition.origin.bottom.right.duration.150ms role="dialog" aria-label="{{ __('assistant.title') }}"
        style="display:none; width: 340px; max-width: calc(100vw - 2rem); width: min(400px, calc(100vw - 3rem));"
        class="absolute bottom-[72px] right-0 flex flex-col overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-lift">

        <div class="flex items-center gap-3 px-5 py-4 text-white" style="background: linear-gradient(135deg, #08298c, #1a63f5);">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15">{{ \App\Support\Icons::svg('sparkle', 'w-5 h-5', '1.75') }}</span>
            <span class="flex-1 text-sm font-semibold">{{ __('assistant.title') }}</span>
            <button type="button" @click="reset()" x-show="messages.length > 1" class="text-xs font-medium text-white/80 hover:text-white">{{ __('ui.asst_reset') }}</button>
        </div>

        <div x-ref="scrollArea" style="height: min(420px, 55vh);" class="space-y-4 overflow-y-auto bg-[#f7f8fa] p-4" aria-live="polite">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.role === 'user' ? 'flex flex-col items-end' : 'flex flex-col items-start'">
                    <div
                        :class="msg.role === 'user' ? 'rounded-br-md bg-teal-600 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-navy-900'"
                        class="max-w-[88%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed"
                        style="white-space: pre-line; overflow-wrap: anywhere;"
                        x-text="msg.text"
                    ></div>
                    <div x-show="msg.actions.length" class="mt-2 flex flex-wrap gap-2">
                        <template x-for="action in msg.actions" :key="action.url">
                            <a :href="action.url" class="hd-btn-primary !px-3.5 !py-2 !text-xs" x-text="action.label"></a>
                        </template>
                    </div>
                    <div x-show="msg.suggestions.length && idx === messages.length - 1" class="mt-2 flex flex-wrap gap-2">
                        <template x-for="suggestion in msg.suggestions" :key="suggestion">
                            <button type="button" @click="send(suggestion)" class="rounded-full border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-700 transition-colors hover:border-teal-300" x-text="suggestion"></button>
                        </template>
                    </div>
                </div>
            </template>
            <p x-show="typing" x-cloak class="text-xs text-slate-500">{{ __('assistant.typing') }}</p>
        </div>

        <form @submit.prevent="send()" class="flex gap-2 border-t border-slate-100 p-3">
            <input x-ref="input" type="text" x-model="input" maxlength="300" placeholder="{{ __('assistant.placeholder') }}" aria-label="{{ __('assistant.placeholder') }}" class="hd-input flex-1 text-sm">
            <button type="submit" :disabled="typing" class="hd-btn-primary !px-4 text-sm">{{ __('assistant.send') }}</button>
        </form>
    </div>
</div>
