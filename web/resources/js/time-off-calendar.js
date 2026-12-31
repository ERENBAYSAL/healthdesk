// Yonetici izin takvimi: ay gorunumu, gunlerdeki randevu sayisi ve tiklayarak tarih araligi secme.
const iso = (date) => [date.getFullYear(), date.getMonth() + 1, date.getDate()].map((part) => String(part).padStart(2, '0')).join('-');
const parse = (text) => new Date(text + 'T00:00:00');

// Ayin son haftasindaysak takvim sonraki aydan acilir; yoksa yalnizca gecmis gunler gorunur.
const firstMonth = (text) => {
    const date = parse(text);

    return iso(new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6)).slice(0, 7);
};

export default (config) => ({
    today: config.today,
    openDays: config.openDays,
    visits: config.visits,
    offs: config.offs,
    locale: document.documentElement.lang || 'tr',
    month: firstMonth(config.from || config.today),
    doctor: config.doctor || '',
    from: config.from || '',
    to: config.to || '',

    get title() {
        return parse(this.month + '-01').toLocaleDateString(this.locale, { month: 'long', year: 'numeric' });
    },

    get weekdays() {
        // 2024-01-01 pazartesidir.
        return [1, 2, 3, 4, 5, 6, 7].map((day) => new Date(2024, 0, day).toLocaleDateString(this.locale, { weekday: 'short' }));
    },

    get days() {
        const first = parse(this.month + '-01');
        const start = new Date(first.getFullYear(), first.getMonth(), 1 - ((first.getDay() + 6) % 7));
        const length = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
        const cells = Math.ceil((((first.getDay() + 6) % 7) + length) / 7) * 7;

        return Array.from({ length: cells }, (_, index) => {
            const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index);
            const day = iso(date);
            const offs = this.offs.filter((off) => off.from <= day && day <= off.to);

            return {
                iso: day,
                number: date.getDate(),
                outside: day.slice(0, 7) !== this.month,
                past: day < this.today,
                closed: !this.openDays.includes(((date.getDay() + 6) % 7) + 1),
                holiday: offs.some((off) => off.doctor === null),
                offs,
                count: this.count(day),
            };
        });
    },

    count(day) {
        const row = this.visits[day] || {};

        return this.doctor ? row[this.doctor] || 0 : Object.values(row).reduce((sum, value) => sum + value, 0);
    },

    get conflicts() {
        if (!this.from) return 0;

        const last = this.to || this.from;

        return Object.keys(this.visits).filter((day) => day >= this.from && day <= last).reduce((sum, day) => sum + this.count(day), 0);
    },

    move(step) {
        const first = parse(this.month + '-01');
        this.month = iso(new Date(first.getFullYear(), first.getMonth() + step, 1)).slice(0, 7);
    },

    get canGoBack() {
        return this.month > this.today.slice(0, 7);
    },

    pick(day) {
        if (day.past) return;

        // Ilk tik baslangic, ikinci tik bitis; tamamlanmis secimden sonra bastan baslar.
        if (!this.from || this.to || day.iso < this.from) {
            this.from = day.iso;
            this.to = '';
        } else {
            this.to = day.iso;
        }
    },

    picked(day) {
        return this.from !== '' && day.iso >= this.from && day.iso <= (this.to || this.from);
    },
});
