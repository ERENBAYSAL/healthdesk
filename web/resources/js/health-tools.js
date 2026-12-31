/** Saglik hesaplayicilari: her degisiklikte sonucu sunucudan ister; formuller tek yerde (HealthCalculator) kalir. */
export default function healthTools(values) {
    return {
        ...values,
        timer: null,
        request: null,

        update() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.load(), 180);
        },

        async load() {
            this.request?.abort();
            this.request = new AbortController();
            const form = this.$refs.form;
            const url = `${form.action}?${new URLSearchParams(new FormData(form))}`;

            try {
                const response = await fetch(url, { signal: this.request.signal });
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                this.$refs.results.innerHTML = page.getElementById('health-results').innerHTML;
            } catch (e) {
                if (e.name !== 'AbortError') form.submit();
            }
        },
    };
}
