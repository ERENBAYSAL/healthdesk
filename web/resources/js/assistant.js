/** Asistan penceresi: soruyu sunucudaki App\Support\Assistant\Brain sinifina sorar. */
export default function assistant({ url, greeting, starters, error }) {
    return {
        open: false,
        input: '',
        typing: false,
        messages: [],

        init() {
            this.reset();
        },

        reset() {
            this.messages = [{ role: 'assistant', text: greeting, actions: [], suggestions: starters }];
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => {
                    this.scroll();
                    this.$refs.input.focus();
                });
            }
        },

        scroll() {
            this.$refs.scrollArea.scrollTop = this.$refs.scrollArea.scrollHeight;
        },

        async send(text = this.input) {
            const message = text.trim();
            if (!message || this.typing) return;

            this.messages.push({ role: 'user', text: message, actions: [], suggestions: [] });
            this.input = '';
            this.typing = true;
            this.$nextTick(() => this.scroll());

            let reply;
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ message }),
                });
                if (!response.ok) throw new Error(response.status);
                reply = await response.json();
            } catch {
                reply = { text: error, actions: [], suggestions: [] };
            }

            this.typing = false;
            this.messages.push({ role: 'assistant', ...reply });
            this.$nextTick(() => this.scroll());
        },
    };
}
