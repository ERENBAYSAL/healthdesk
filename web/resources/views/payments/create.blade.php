<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('payment.title') }}</h2>
    </x-slot>

    @if(session('status'))
        <div class="rounded-2xl border border-sky-200 bg-sky-50 text-sky-900 p-4 mb-6 text-sm max-w-3xl mx-auto">
            {{ session('status') }}
        </div>
    @endif

    <div
        class="max-w-3xl mx-auto grid md:grid-cols-2 gap-6 items-stretch"
        x-data="{
            holder: @js(old('card_holder', '')),
            digits: @js((string) old('card_number', '')),
            expiry: @js((string) old('expiry', '')),
            cvv: '',
            flipped: false,
            get formattedNumber() {
                let d = this.digits.padEnd(16, '•');
                let groups = [];
                for (let i = 0; i < 16; i += 4) groups.push(d.slice(i, i + 4));
                return groups.join(' ');
            },
            onNumberInput(e) {
                this.digits = e.target.value.replace(/\D/g, '').slice(0, 16);
                e.target.value = this.digits.replace(/(.{4})/g, '$1 ').trim();
            },
            onExpiryInput(e) {
                let d = e.target.value.replace(/\D/g, '').slice(0, 4);
                if (d.length >= 3) d = d.slice(0, 2) + '/' + d.slice(2);
                this.expiry = d;
                e.target.value = d;
            }
        }"
    >
        <!-- Sol: Form -->
        <div class="order-2 md:order-1">
            <div class="hd-card h-full p-8">
                <div class="flex items-center gap-2 mb-6">
                    <svg class="w-5 h-5 text-navy-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" /></svg>
                    <p class="hd-eyebrow">{{ __('payment.card_details') }}</p>
                </div>

                <form method="POST" action="{{ route('payments.store', $invoice) }}">
                    @csrf

                    <div>
                        <label for="card_holder" class="hd-label">{{ __('payment.card_holder') }}</label>
                        <input id="card_holder" class="hd-input" type="text" name="card_holder" x-model="holder" required placeholder="{{ __('payment.card_holder_placeholder') }}">
                        <x-input-error :messages="$errors->get('card_holder')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label for="card_number" class="hd-label">{{ __('payment.card_number') }}</label>
                        <input id="card_number" class="hd-input font-mono-data" type="text" name="card_number" inputmode="numeric" placeholder="0000 0000 0000 0000" value="{{ trim(chunk_split((string) old('card_number', ''), 4, ' ')) }}" @input="onNumberInput($event)">
                        <x-input-error :messages="$errors->get('card_number')" class="mt-2" />
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-4">
                        <div>
                            <label for="expiry" class="hd-label">{{ __('payment.expiry') }}</label>
                            <input id="expiry" class="hd-input font-mono-data" type="text" name="expiry" required placeholder="AA/YY" maxlength="5" value="{{ old('expiry') }}" @input="onExpiryInput($event)">
                            <x-input-error :messages="$errors->get('expiry')" class="mt-2" />
                        </div>
                        <div>
                            <label for="cvv" class="hd-label">{{ __('payment.cvv') }}</label>
                            <input id="cvv" class="hd-input font-mono-data" type="text" name="cvv" x-model="cvv" required placeholder="•••" maxlength="4" @focus="flipped = true" @blur="flipped = false">
                            <x-input-error :messages="$errors->get('cvv')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-8">
                        <button class="hd-btn-primary w-full text-center justify-center">{{ __('payment.pay_button', ['amount' => number_format($invoice->patient_payable_amount, 2)]) }}</button>
                    </div>

                    <p class="text-xs text-gray-400 text-center mt-4">{{ __('payment.security_note') }}</p>
                    <p class="text-xs text-center" style="margin-top:8px;color:#b45309;">{{ __('payment.demo_card_hint') }}</p>
                </form>
            </div>
        </div>

        <!-- Sag: Canli kart onizlemesi -->
        <div class="order-1 flex flex-col gap-6 md:order-2">
            <div class="relative w-full" style="aspect-ratio: 1.586;">

                <!-- On yuz -->
                <div
                    x-show="!flipped"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="absolute inset-0 p-6 flex flex-col justify-between text-white shadow-xl overflow-hidden"
                    style="border-radius: 16px; background: linear-gradient(135deg, #1a63f5 0%, #08298c 100%);"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-display text-lg tracking-wide">HEALTHDESK</span>
                        <svg class="w-8 h-8 opacity-80 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" /></svg>
                    </div>

                    <p class="font-mono-data tracking-widest truncate" style="font-size: clamp(0.9rem, 4vw, 1.375rem);" x-text="formattedNumber"></p>

                    <div class="flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] uppercase tracking-wide opacity-60 mb-1">{{ __('payment.card_holder') }}</p>
                            <p class="text-sm font-semibold uppercase truncate" x-text="holder || '{{ __('payment.card_holder_placeholder') }}'"></p>
                        </div>
                        <div class="shrink-0">
                            <p class="text-[10px] uppercase tracking-wide opacity-60 mb-1">{{ __('payment.expiry') }}</p>
                            <p class="text-sm font-mono-data" x-text="expiry || 'AA/YY'"></p>
                        </div>
                    </div>
                </div>

                <!-- Arka yuz -->
                <div
                    x-show="flipped"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="absolute inset-0 text-white shadow-xl overflow-hidden"
                    style="border-radius: 16px; background: linear-gradient(135deg, #1a63f5 0%, #08298c 100%);"
                    x-cloak
                >
                    <div class="w-full bg-black/80" style="height: 20%; margin-top: 14%;"></div>
                    <div class="px-6 mt-6">
                        <div class="bg-white/90 rounded flex items-center justify-end px-3" style="height: 32px;">
                            <span class="font-mono-data text-navy-900 text-sm tracking-widest" x-text="cvv || '•••'"></span>
                        </div>
                        <p class="text-[10px] opacity-60 mt-2 text-right">CVV</p>
                    </div>
                </div>
            </div>

            <div class="hd-card flex-1 overflow-hidden">
                <div class="text-white px-8 py-6" style="background: linear-gradient(150deg, #08298c, #1a63f5 72%, #4fa8ff);">
                    <p class="text-navy-300 text-xs mb-1">{{ __('payment.invoice_summary') }}</p>
                    <p class="font-display text-lg">{{ $invoice->appointment->doctor->user->name }}</p>
                    <p class="text-navy-300 text-xs font-mono-data">{{ $invoice->appointment->scheduled_at->format('d.m.Y H:i') }}</p>
                </div>

                <div class="p-8 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">{{ __('clinical.amount') }}</span>
                        <span class="font-mono-data text-navy-900">{{ number_format($invoice->amount, 2) }} ₺</span>
                    </div>

                    @if($invoice->sgk_covered_amount > 0)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">{{ __('clinical.sgk_covered_amount') }}</span>
                            <span class="font-mono-data text-emerald-700">- {{ number_format($invoice->sgk_covered_amount, 2) }} ₺</span>
                        </div>
                    @endif

                    <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                        <span class="font-semibold text-navy-900">{{ __('payment.total_payable') }}</span>
                        <span class="font-display text-2xl text-navy-900">{{ number_format($invoice->patient_payable_amount, 2) }} ₺</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
