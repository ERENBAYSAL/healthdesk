// Personelin hasta adina randevu alma ekrani: doktor, gun ve saat secimi.
const fold = (text) => text.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i');

export default (config) => ({
    doctors: config.doctors,
    query: '',
    specialty: '',
    doctorId: config.doctorId ? String(config.doctorId) : '',
    date: '',
    slots: [],
    message: '',
    scheduledAt: '',
    loading: false,
    request: 0,

    matches(id) {
        const doctor = this.doctors[id];

        return (!this.specialty || doctor.specialty === this.specialty) && fold(doctor.name + ' ' + doctor.label).includes(fold(this.query.trim()));
    },

    get anyMatch() {
        return Object.keys(this.doctors).some((id) => this.matches(id));
    },

    get doctor() {
        return this.doctors[this.doctorId] || null;
    },

    get time() {
        return this.slots.find((slot) => slot.starts_at === this.scheduledAt)?.time || '';
    },

    get dateLabel() {
        return this.date ? new Date(this.date + 'T12:00:00').toLocaleDateString(config.locale, { day: 'numeric', month: 'long', weekday: 'long' }) : '';
    },

    part(name) {
        return this.slots.filter((slot) => (slot.time < '12:00') === (name === 'morning'));
    },

    pickDoctor(id) {
        this.doctorId = String(id);
        this.load();
    },

    pickDate(date) {
        this.date = date;
        this.load();
    },

    async load() {
        const current = ++this.request;
        this.slots = [];
        this.scheduledAt = '';
        this.message = '';
        this.loading = false;

        if (!this.doctorId || !this.date) return;

        this.loading = true;

        try {
            const params = new URLSearchParams({ patient_id: config.patientId, doctor_id: this.doctorId, date: this.date });
            const response = await fetch(config.url + '?' + params, { headers: { Accept: 'application/json' } });
            const data = await response.json();

            // Bu arada baska doktor veya gun secildiyse gec gelen yanit atilir.
            if (current !== this.request) return;

            this.slots = data.slots || [];
            this.message = data.message || '';
        } catch {
            if (current !== this.request) return;
        }

        this.loading = false;
    },
});
