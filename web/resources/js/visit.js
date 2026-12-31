/** Doktorun muayene ekrani: recete satirlari, alerji uyarisi, sablonlar ve kontrol randevusu. */

const MAP = { ç: 'c', ğ: 'g', ı: 'i', ö: 'o', ş: 's', ü: 'u' };
const fold = (text) => text.toLocaleLowerCase('tr').normalize('NFC').replace(/[çğıöşü]/g, (c) => MAP[c]);

export function medicineRows({ open = false, rows, allergies, templates, warning }) {
    return {
        open,
        medicines: rows,
        templates,
        // Sunucu da ayni denetimi yapar; bu yalnizca yazarken gosterilen uyaridir.
        get warnings() {
            return this.medicines
                .filter((row) => row.name)
                .map((row) => ({ row, hit: allergies.find((a) => fold(row.name).includes(a.term)) }))
                .filter(({ hit }) => hit)
                .map(({ row, hit }) => warning.replace(':medicine', row.name).replace(':source', hit.source));
        },
        add() {
            this.medicines.push({ name: '', dosage: '' });
        },
        useTemplate(id) {
            const template = this.templates.find((t) => t.id === Number(id));
            if (!template) return;
            const filled = this.medicines.filter((row) => row.name || row.dosage);
            this.medicines = [...filled, ...template.content.medicines.map((row) => ({ ...row }))];
        },
    };
}

export function templateSaver({ url, type }) {
    return {
        naming: false,
        name: '',
        state: '',

        async save(fields, onSaved) {
            const body = new FormData();
            body.append('type', type);
            body.append('name', this.name);
            fields.forEach(([key, value]) => body.append(key, value));

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body,
                });
                if (!response.ok) throw new Error(response.status);
                onSaved(await response.json());
                this.state = 'saved';
                this.naming = false;
                this.name = '';
            } catch {
                this.state = 'failed';
            }
        },
    };
}

export function followUp({ url, date, slot }) {
    return {
        date,
        slot,
        slots: [],
        message: '',
        loading: false,

        init() {
            if (this.date) this.load(true);
        },

        inDays(days) {
            const day = new Date();
            day.setDate(day.getDate() + days);
            // Hafta sonuna denk gelirse pazartesiye kayar.
            while ([0, 6].includes(day.getDay())) day.setDate(day.getDate() + 1);
            this.date = `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, '0')}-${String(day.getDate()).padStart(2, '0')}`;
            this.load();
        },

        clear() {
            this.date = this.slot = this.message = '';
            this.slots = [];
        },

        async load(keep = false) {
            if (!keep) this.slot = '';
            if (!this.date) return this.clear();
            this.loading = true;
            try {
                const response = await fetch(`${url}?date=${this.date}`, { headers: { Accept: 'application/json' } });
                const data = await response.json();
                this.slots = data.slots ?? [];
                this.message = data.message ?? '';
            } finally {
                this.loading = false;
            }
        },
    };
}
