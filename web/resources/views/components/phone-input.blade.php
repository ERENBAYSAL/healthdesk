@props(['name', 'value' => ''])

<div
    x-data="{
        raw: '{{ preg_replace('/\D/', '', $value ?? '') }}',
        format() {
            let d = this.raw.slice(0, 11);
            let out = '';
            if (d.length > 0) out = d.slice(0, 1);
            if (d.length > 1) out += ' (' + d.slice(1, Math.min(4, d.length));
            if (d.length >= 4) out += ')';
            if (d.length > 4) out += ' ' + d.slice(4, Math.min(7, d.length));
            if (d.length > 7) out += ' ' + d.slice(7, Math.min(9, d.length));
            if (d.length > 9) out += ' ' + d.slice(9, Math.min(11, d.length));
            return out;
        },
        onInput(e) {
            this.raw = e.target.value.replace(/\D/g, '').slice(0, 11);
            this.$refs.display.value = this.format();
        }
    }"
    x-init="$refs.display.value = format()"
>
    <input type="hidden" name="{{ $name }}" :value="raw">
    <input
        x-ref="display"
        type="text"
        inputmode="numeric"
        placeholder="0 (5XX) XXX XX XX"
        @input="onInput($event)"
        {{ $attributes->merge(['class' => 'hd-input']) }}
    >
</div>
