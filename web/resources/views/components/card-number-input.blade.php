@props(['name'])

<div
    x-data="{
        raw: '',
        format() {
            let d = this.raw.slice(0, 16);
            return d.replace(/(.{4})/g, '$1 ').trim();
        },
        onInput(e) {
            this.raw = e.target.value.replace(/\D/g, '').slice(0, 16);
            this.$refs.display.value = this.format();
        }
    }"
>
    <input type="hidden" name="{{ $name }}" :value="raw">
    <input
        x-ref="display"
        type="text"
        inputmode="numeric"
        placeholder="0000 0000 0000 0000"
        @input="onInput($event)"
        {{ $attributes->merge(['class' => 'hd-input font-mono-data']) }}
    >
</div>
