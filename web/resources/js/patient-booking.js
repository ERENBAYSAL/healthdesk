// Hastanin randevu ekrani: bolum, doktor, gun ve saat ayni sayfada secilir; ozet yanda canli durur.
const pad = (number) => String(number).padStart(2, '0');
const iso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const minutes = (time) => time.split(':').reduce((hour, minute) => Number(hour) * 60 + Number(minute));
const DAYS = 14;

export default (config) => ({
    doctors: config.doctors,
    booked: config.booked,
    specialty: '',
    doctorId: 0,
    date: '',
    time: '',
    submitting: false,
    days: [],

    init() {
        this.days = Array.from({ length: DAYS }, (_, index) => {
            const date = new Date();
            date.setHours(0, 0, 0, 0);
            date.setDate(date.getDate() + index);

            return { iso: iso(date), date, open: config.openDays.includes(((date.getDay() + 6) % 7) + 1) };
        });

        if (this.doctors[config.doctorId]) {
            this.specialty = this.doctors[config.doctorId].specialty;
            this.doctorId = config.doctorId;
        }
    },

    get doctor() {
        return this.doctors[this.doctorId] || null;
    },

    get scheduledAt() {
        return this.date && this.time ? `${this.date}T${this.time}` : '';
    },

    get dateLabel() {
        return this.date ? this.format(this.date, { weekday: 'long', day: 'numeric', month: 'long' }) : '';
    },

    format(day, options) {
        return new Date(day + 'T12:00:00').toLocaleDateString(config.locale, options);
    },

    worksOn(doctorId, day) {
        return day.open && !(config.timeOff.all || []).includes(day.iso) && !(config.timeOff[doctorId] || []).includes(day.iso);
    },

    // Doktorun o gunku saatleri; bugunun gecmis saatleri listeye girmez.
    slots(doctorId, day) {
        if (!doctorId || !this.worksOn(doctorId, day)) return [];

        const now = new Date();
        const past = day.iso === iso(now) ? now.getHours() * 60 + now.getMinutes() : -1;
        const taken = this.booked[doctorId] || [];
        const list = [];

        for (let at = minutes(config.start); at + config.slot <= minutes(config.end); at += config.slot) {
            const time = `${pad(Math.floor(at / 60))}:${pad(at % 60)}`;
            if (at > past) list.push({ time, taken: taken.includes(`${day.iso} ${time}`) });
        }

        return list;
    },

    freeCount(doctorId, day) {
        return this.slots(doctorId, day).filter((slot) => !slot.taken).length;
    },

    firstFree(doctorId) {
        for (const day of this.days) {
            const slot = this.slots(doctorId, day).find((item) => !item.taken);
            if (slot) return `${this.format(day.iso, { day: 'numeric', month: 'short', weekday: 'short' })}, ${slot.time}`;
        }

        return '';
    },

    part(name) {
        const day = this.days.find((item) => item.iso === this.date);

        return day ? this.slots(this.doctorId, day).filter((slot) => slot.time < '12:00' === (name === 'morning')) : [];
    },

    chooseSpecialty(key) {
        if (this.specialty !== key) {
            this.specialty = key;
            this.doctorId = 0;
            this.date = this.time = '';
        }

        this.show('doctors');
    },

    chooseDoctor(id) {
        if (this.doctorId !== id) {
            this.doctorId = id;
            this.date = this.time = '';
        }

        this.show('when');
    },

    async chooseDate(day) {
        this.date = day.iso;
        this.time = '';

        // Sayfa acikken baskasi saat almis olabilir; o gunun dolu saatleri yeniden sorulur.
        const doctorId = this.doctorId;

        try {
            const response = await fetch(`${config.url}?doctor_id=${doctorId}&date=${day.iso}`, { headers: { Accept: 'application/json' } });
            const { booked } = await response.json();
            const others = (this.booked[doctorId] || []).filter((at) => !at.startsWith(day.iso));
            this.booked = { ...this.booked, [doctorId]: [...others, ...booked] };
            if (this.date === day.iso && booked.includes(`${day.iso} ${this.time}`)) this.time = '';
        } catch {
            // Sunucu kayitta yine denetler.
        }
    },

    show(name) {
        this.$nextTick(() => {
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.$refs[name]?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
        });
    },
});
