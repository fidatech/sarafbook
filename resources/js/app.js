// Atlas front-end. Livewire brings Alpine; this file adds the service worker, the offline banner,
// the account picker and amount input helpers. Kept small: it is downloaded once and cached.

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname.endsWith('.localhost'))) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

// Select2 for every drop-down: loaded after the page is up, so the first screen does not wait for it
import('./select2.js').catch(() => {});

const setOnline = () => document.documentElement.toggleAttribute('data-offline', !navigator.onLine);
addEventListener('online', setOnline);
addEventListener('offline', setOnline);
setOnline();

document.addEventListener('click', (e) => {
    if (e.target.closest('[data-print]')) { e.preventDefault(); window.print(); }
});

// The buttons of the page header are written by the page component but drawn by the layout, outside the component, where
// Livewire does not listen. Their wire:click and wire:model are passed on to the page component here.
const pageComponent = () => document.querySelector('main > [wire\\:id]');
document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-page-actions] [wire\\:click]');
    const page = el && pageComponent();
    if (!page || el.disabled || el.closest('[wire\\:id]')) return;
    const ask = el.getAttribute('wire:confirm');
    if (ask && !window.confirm(ask)) return;
    const call = window.Alpine.evaluate(page, '$wire.' + el.getAttribute('wire:click'));
    if (call?.finally) { el.disabled = true; call.finally(() => { el.disabled = false; }).catch(() => {}); }
});
document.addEventListener('change', (e) => {
    const el = e.target.closest?.('[data-page-actions] [wire\\:model\\.live]');
    const page = el && pageComponent();
    if (page && !el.closest('[wire\\:id]')) window.Alpine.evaluate(page, '$wire').set(el.getAttribute('wire:model.live'), el.value);
});

// A WhatsApp button of an account without a number: the message is copied, to be pasted and sent by hand.
const toast = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: { message } }));
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[data-wa="copy"]');
    if (!a) return;
    e.preventDefault();
    const text = fetch(a.href + (a.href.includes('?') ? '&' : '?') + 'text=1', { headers: { Accept: 'text/plain' }, credentials: 'same-origin' }).then((r) => { if (!r.ok) throw new Error(r.status); return r.text(); });
    const done = () => toast(a.dataset.copied || 'Copied');
    const byHand = () => window.open(a.href, '_blank', 'noopener');     // the plain text, to copy from
    try {
        if (window.ClipboardItem && navigator.clipboard?.write) {
            // Safari only lets the page copy if the copy starts inside the click: the text may arrive later
            navigator.clipboard.write([new ClipboardItem({ 'text/plain': text.then((t) => new Blob([t], { type: 'text/plain' })) })]).then(done, () => text.then((t) => navigator.clipboard.writeText(t)).then(done, byHand));
        } else if (navigator.clipboard?.writeText) {
            text.then((t) => navigator.clipboard.writeText(t)).then(done, byHand);
        } else { byHand(); }
    } catch (err) { byHand(); }
});

// "12,500.5" → "12500.5"; also accepts Persian/Arabic digits typed on phone keyboards.
const toLatin = (s) => String(s ?? '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[٫]/g, '.').replace(/[٬,\s]/g, '');
// only the digits: the spaces of a name stay
const latinDigits = (s) => String(s ?? '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
const group = (s) => { const [i, f] = toLatin(s).split('.'); const g = (i || '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ','); return f !== undefined ? g + '.' + f.slice(0, 4) : g; };

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // <input x-data x-amount wire:model="amount">: shows 12,500 while typing, sends 12500 to the server.
    Alpine.directive('amount', (el) => {
        el.setAttribute('inputmode', 'decimal');
        el.setAttribute('dir', 'ltr');
        el.addEventListener('input', () => {
            const pos = el.value.length - el.selectionStart;
            const raw = toLatin(el.value).replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1');
            el.value = group(raw);
            el.setSelectionRange(el.value.length - pos, el.value.length - pos);
            el.dataset.raw = raw;
        });
    });

    // <input x-latin>: emails, passwords and addresses are always English. Persian/Arabic digits become
    // 0-9; any other non-English letter is removed and a hint asks to switch the keyboard.
    Alpine.directive('latin', (el, { modifiers }) => {
        el.setAttribute('dir', 'ltr');
        el.setAttribute('lang', 'en');
        el.setAttribute('autocapitalize', 'off');
        el.setAttribute('autocorrect', 'off');
        el.setAttribute('spellcheck', 'false');
        const hint = el.closest('[data-field]')?.querySelector('[data-latin-hint]');
        el.addEventListener('input', () => {
            let v = el.value.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
            const clean = modifiers.includes('lower') ? v.toLowerCase() : v;
            const ascii = clean.replace(/[^\x20-\x7E]/g, '');
            if (ascii !== el.value) {
                const pos = el.selectionStart - (el.value.length - ascii.length);
                el.value = ascii;
                try { el.setSelectionRange(pos, pos); } catch (e) {}
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (hint && clean !== ascii) { hint.hidden = false; clearTimeout(hint._t); hint._t = setTimeout(() => (hint.hidden = true), 3500); }
        });
    });

    // Searchable account picker bound with wire:model; asks the server for at most 12 matches.
    Alpine.data('accountPicker', (opts = {}) => ({
        value: null, label: opts.label || '', q: '', open: false, items: [], active: 0, loading: false, timer: null,
        url: opts.url, types: opts.types || '',
        init() { this.$watch('value', (v) => { if (!v) this.label = ''; }); },
        search() {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                this.loading = true;
                try {
                    const r = await fetch(`${this.url}?q=${encodeURIComponent(latinDigits(this.q).trim())}&types=${this.types}`, { headers: { Accept: 'application/json' } });
                    this.items = await r.json(); this.active = 0; this.open = true;
                } catch (e) { this.items = []; }
                this.loading = false;
            }, 220);
        },
        pick(i) {
            const it = this.items[i]; if (!it) return;
            this.value = it.id; this.label = `${it.name} · #${it.n}`; this.q = ''; this.open = false;
        },
        clear() { this.value = null; this.label = ''; this.q = ''; this.$nextTick(() => this.$refs.q?.focus()); },
        key(e) {
            if (e.key === 'ArrowDown') { this.active = Math.min(this.active + 1, this.items.length - 1); e.preventDefault(); }
            if (e.key === 'ArrowUp') { this.active = Math.max(this.active - 1, 0); e.preventDefault(); }
            if (e.key === 'Enter' && this.open) { this.pick(this.active); e.preventDefault(); }
            if (e.key === 'Escape') this.open = false;
        },
    }));
});


// WhatsApp number with a country picker: the value kept for the server is "+<code><number>".
document.addEventListener('alpine:init', () => {
    window.Alpine.data('phoneInput', (countries, fallback, model) => ({
        countries, model, open: false, q: '', local: '',
        country: countries.find((c) => c.iso === fallback) || countries[0],
        init() { this.parse(this.model || ''); },
        get filtered() { const q = this.q.trim().toLowerCase(); return q ? this.countries.filter((c) => c.find.includes(q)) : this.countries; },
        digits(v) { return String(v).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D+/g, ''); },
        // "+93 700…" or "0093700…" picks the country; a local "0700…" keeps the chosen one
        parse(v) {
            const raw = String(v).trim();
            let d = this.digits(raw);
            if (raw.startsWith('+') || raw.startsWith('00')) {
                if (raw.startsWith('00')) d = d.slice(2);
                const hit = [...this.countries].sort((a, b) => b.dial.length - a.dial.length).find((c) => d.startsWith(c.dial));
                if (hit) { if (hit.dial !== this.country.dial) this.country = hit; d = d.slice(hit.dial.length); }
            }
            this.local = d.replace(/^0+/, '');
            this.sync();
        },
        pick(c) { this.country = c; this.open = false; this.q = ''; this.sync(); this.$nextTick(() => this.$el.querySelector('input[type=tel]').focus()); },
        sync() { const d = this.digits(this.local).replace(/^0+/, ''); this.model = d ? '+' + this.country.dial + d : ''; },
    }));
});


// Stability: when the session ran out (419) or the server answers with an error page, do not show Livewire's
// raw popup. Reload once for an expired page; otherwise say it in a toast and keep the page usable.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 419) {
                preventDefault();
                if (!sessionStorage.getItem('reloaded419')) { sessionStorage.setItem('reloaded419', '1'); location.reload(); }
                return;
            }
            if (status >= 500) {
                preventDefault();
                const msg = document.documentElement.dataset[navigator.onLine ? 'msgError' : 'msgOffline'];
                window.dispatchEvent(new CustomEvent('toast', { detail: { message: msg } }));
            }
        });
    });
    setTimeout(() => sessionStorage.removeItem('reloaded419'), 5000);
});

// Calendars: dates are kept Gregorian ("2026-12-16"); these boxes let people pick them in Hijri Shamsi or Hijri Qamari.
// Same arithmetic as App\Support\Cal.
const Calendars = {
    div: (a, b) => Math.trunc(a / b),
    g2d(y, m, d) { const a = this.div(14 - m, 12), yy = y + 4800 - a, mm = m + 12 * a - 3; return d + this.div(153 * mm + 2, 5) + 365 * yy + this.div(yy, 4) - this.div(yy, 100) + this.div(yy, 400) - 32045; },
    d2g(j) { let a = j + 32044, b = this.div(4 * a + 3, 146097), c = a - this.div(146097 * b, 4), d = this.div(4 * c + 3, 1461), e = c - this.div(1461 * d, 4), m = this.div(5 * e + 2, 153); return [100 * b + d - 4800 + this.div(m, 10), m + 3 - 12 * this.div(m, 10), e - this.div(153 * m + 2, 5) + 1]; },
    shamsi: {
        from(gy, gm, gd) {
            const D = Calendars.div, gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334], gy2 = gm > 2 ? gy + 1 : gy;
            let days = 355666 + 365 * gy + D(gy2 + 3, 4) - D(gy2 + 99, 100) + D(gy2 + 399, 400) + gd + gdm[gm - 1];
            let jy = -1595 + 33 * D(days, 12053); days %= 12053; jy += 4 * D(days, 1461); days %= 1461;
            if (days > 365) { jy += D(days - 1, 365); days = (days - 1) % 365; }
            return days < 186 ? [jy, 1 + D(days, 31), 1 + days % 31] : [jy, 7 + D(days - 186, 30), 1 + (days - 186) % 30];
        },
        to(jy, jm, jd) {
            const D = Calendars.div; jy += 1595;
            let days = -355668 + 365 * jy + D(jy, 33) * 8 + D((jy % 33) + 3, 4) + jd + (jm < 7 ? (jm - 1) * 31 : (jm - 7) * 30 + 186);
            let gy = 400 * D(days, 146097); days %= 146097;
            if (days > 36524) { gy += 100 * D(--days, 36524); days %= 36524; if (days >= 365) days++; }
            gy += 4 * D(days, 1461); days %= 1461;
            if (days > 365) { gy += D(days - 1, 365); days = (days - 1) % 365; }
            let gd = days + 1, gm = 0;
            const sal = [0, 31, (gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0 ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
            for (; gm < 13 && gd > sal[gm]; gm++) gd -= sal[gm];
            return [gy, gm, gd];
        },
    },
    qamari: {
        from(gy, gm, gd) {
            const D = Calendars.div; let l = Calendars.g2d(gy, gm, gd) - 1948440 + 10632; const n = D(l - 1, 10631); l = l - 10631 * n + 354;
            const j = D(10985 - l, 5316) * D(50 * l, 17719) + D(l, 5670) * D(43 * l, 15238);
            l = l - D(30 - j, 15) * D(17719 * j, 50) - D(j, 16) * D(15238 * j, 43) + 29;
            const m = D(24 * l, 709); return [30 * n + j - 30, m, l - D(709 * m, 24)];
        },
        to(y, m, d) { const D = Calendars.div; return Calendars.d2g(D(11 * y + 3, 30) + 354 * y + 30 * m - D(m - 1, 2) + d + 1948440 - 385); },
    },
};
window.Calendars = Calendars;

// One date in any calendar <-> "YYYY-MM-DD" (always Gregorian underneath)
const calOf = (cal, iso) => { const [y, m, d] = iso.split('-').map(Number); return cal === 'gregorian' || !Calendars[cal] ? [y, m, d] : Calendars[cal].from(y, m, d); };
const isoOf = (cal, y, m, d) => { const g = cal === 'gregorian' || !Calendars[cal] ? [y, m, d] : Calendars[cal].to(y, m, d); return g[0] + '-' + String(g[1]).padStart(2, '0') + '-' + String(g[2]).padStart(2, '0'); };
const isoDate = (date) => date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
const monthLength = (cal, y, m) => { for (let d = 31; d > 28; d--) { const b = calOf(cal, isoOf(cal, y, m, d)); if (b[1] === m && b[2] === d) return d; } return 28; };

// The date range picker: one button, a calendar of two months in the user's calendar, and the usual periods.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('dateRange', (cal, from, to, opts = {}) => ({
        from, to, open: false, a: '', b: '', hover: '', vy: 0, vm: 0, months: opts.months || [], days: opts.days || [], wide: window.innerWidth >= 768,
        init() { this.$watch('open', (v) => { if (v) this.start(); }); },
        start() { this.a = this.from || ''; this.b = this.to || ''; const [y, m] = calOf(cal, this.b || this.a || isoDate(new Date())); this.vy = y; this.vm = m; this.wide = window.innerWidth >= 768; if (this.wide && !(this.a && this.b && this.a.slice(0, 7) === this.b.slice(0, 7))) this.step(-1); if (this.wide && this.a && this.b) { const [ay, am] = calOf(cal, this.a); const [by, bm] = calOf(cal, this.b); if (ay === by && am === bm) { this.vy = ay; this.vm = am; this.step(-1); } } },
        step(n) { let m = this.vm + n, y = this.vy; while (m < 1) { m += 12; y--; } while (m > 12) { m -= 12; y++; } this.vy = y; this.vm = m; },
        panes() { const list = [[this.vy, this.vm]]; if (this.wide) { let m = this.vm + 1, y = this.vy; if (m > 12) { m = 1; y++; } list.push([y, m]); } return list; },
        cells(y, m) {
            const first = new Date(isoOf(cal, y, m, 1) + 'T12:00:00'), lead = (first.getDay() + 1) % 7, out = [];     // the week starts on Saturday
            for (let i = 0; i < lead; i++) out.push(null);
            for (let d = 1, n = monthLength(cal, y, m); d <= n; d++) out.push({ d, iso: isoOf(cal, y, m, d) });
            return out;
        },
        pick(iso) { if (!this.a || (this.a && this.b)) { this.a = iso; this.b = ''; } else if (iso < this.a) { this.b = this.a; this.a = iso; this.apply(); } else { this.b = iso; this.apply(); } },
        state(iso) { const end = this.b || (this.a && this.hover >= this.a ? this.hover : ''); if (iso === this.a || iso === this.b) return 'edge'; if (this.a && end && iso > this.a && iso < end) return 'in'; return ''; },
        apply() { if (!this.a) return; this.from = this.a; this.to = this.b || this.a; this.open = false; },
        clear() { this.from = ''; this.to = ''; this.a = this.b = ''; this.open = false; },
        preset(name) {
            const today = new Date(), shift = (n) => { const x = new Date(today); x.setDate(x.getDate() + n); return isoDate(x); }, t = isoDate(today);
            const [y, m] = calOf(cal, t);
            const month = (yy, mm) => [isoOf(cal, yy, mm, 1), isoOf(cal, yy, mm, monthLength(cal, yy, mm))];
            const set = { today: [t, t], yesterday: [shift(-1), shift(-1)], week: [shift(-6), t], month30: [shift(-29), t],
                thisMonth: [month(y, m)[0], t], lastMonth: m === 1 ? month(y - 1, 12) : month(y, m - 1), thisYear: [isoOf(cal, y, 1, 1), t] }[name];
            if (!set) return this.clear();
            [this.a, this.b] = set; this.apply();
        },
        show(iso) { if (!iso) return ''; const [y, m, d] = calOf(cal, iso); return y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0'); },
        get label() { return this.from || this.to ? (this.from ? this.show(this.from) : '…') + (this.to && this.to !== this.from ? ' → ' + this.show(this.to) : (this.to ? '' : ' → …')) : ''; },
        isToday(iso) { return iso === isoDate(new Date()); },
    }));
});
const pad = (n) => String(n).padStart(2, '0');

document.addEventListener('alpine:init', () => {
    // Three boxes (day, month, year) in the user's calendar; the Livewire value stays "YYYY-MM-DD" (or "YYYY-MM-DDTHH:mm").
    window.Alpine.data('calDate', (cal, model, withTime) => ({
        model, y: '', m: '', d: '', t: '',
        init() { this.read(); this.$watch('model', () => this.read()); },
        read() {
            const v = String(this.model || '');
            const hit = v.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}:\d{2}))?/);
            if (!hit) { this.y = this.m = this.d = ''; return; }
            const [y, m, d] = Calendars[cal].from(+hit[1], +hit[2], +hit[3]);
            this.y = String(y); this.m = String(m); this.d = String(d); this.t = hit[4] || this.t || '';
        },
        get days() {
            if (!this.y || !this.m) return 31;
            for (let d = 31; d > 28; d--) { const g = Calendars[cal].to(+this.y, +this.m, d); const b = Calendars[cal].from(...g); if (b[1] === +this.m && b[2] === d) return d; }
            return 29;
        },
        write() {
            if (!this.y || !this.m || !this.d) { if (!this.y && !this.m && !this.d && this.model) this.model = ''; return; }
            if (+this.d > this.days) this.d = String(this.days);
            const [gy, gm, gd] = Calendars[cal].to(+this.y, +this.m, +this.d);
            const v = gy + '-' + pad(gm) + '-' + pad(gd) + (withTime ? 'T' + (this.t || '00:00') : '');
            if (v !== this.model) this.model = v;
        },
        clear() { this.y = this.m = this.d = ''; this.model = ''; },
    }));
});


// ---------------------------------------------------------------------------------------------------------------
// Dialogs. Every overlay marked role="dialog" (or "alertdialog") with aria-modal gets the same behaviour, however
// it is opened: the page behind stops scrolling, the keyboard stays inside the dialog (Tab goes round), the first
// field is focused, and when it closes the keyboard goes back to the button that opened it.
// ---------------------------------------------------------------------------------------------------------------
(() => {
    const SELECTOR = '[role="dialog"][aria-modal="true"], [role="alertdialog"][aria-modal="true"]';
    const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const shown = (el) => el.isConnected && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
    const open = new Map();   // dialog -> the element that had the keyboard before it opened
    const top = () => { let last = null; open.forEach((_, d) => { last = d; }); return last; };
    const fields = (d) => [...d.querySelectorAll(FOCUSABLE)].filter((el) => shown(el) && !el.classList.contains('select2-hidden-accessible'));

    const enter = (d) => {
        open.set(d, lastOutside && !d.contains(lastOutside) ? lastOutside : null);
        document.documentElement.classList.add('dialog-open');
        setTimeout(() => {
            if (!open.has(d) || d.contains(document.activeElement)) return;      // the form already chose its own first field
            const first = d.querySelector('[autofocus]') || fields(d).find((el) => /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && el.type !== 'checkbox')
                || fields(d).find((el) => !el.classList.contains('dlg-close')) || fields(d)[0];
            if (first) first.focus({ preventScroll: true });
        }, 80);
    };
    const leave = (d) => {
        const opener = open.get(d);
        open.delete(d);
        if (!open.size) document.documentElement.classList.remove('dialog-open');
        if (opener && opener.isConnected && shown(opener) && (!document.activeElement || document.activeElement === document.body || d.contains(document.activeElement) || !shown(document.activeElement))) opener.focus({ preventScroll: true });
    };
    // the last control that had the keyboard (or was pressed) outside every dialog: where focus returns on closing
    let lastOutside = null;
    const note = (e) => { const el = e.target.closest ? e.target.closest('a[href], button, input, select, textarea, [tabindex]') : null; if (el && !el.closest(SELECTOR)) lastOutside = el; };
    document.addEventListener('focusin', note, true);
    document.addEventListener('pointerdown', note, true);
    let queued = false;
    const check = () => {
        queued = false;
        const now = new Set([...document.querySelectorAll(SELECTOR)].filter(shown));
        open.forEach((_, d) => { if (!now.has(d)) leave(d); });
        now.forEach((d) => { if (!open.has(d)) enter(d); });
    };
    const queue = () => { if (!queued) { queued = true; requestAnimationFrame(check); } };

    document.addEventListener('keydown', (e) => {
        const d = top();
        if (!d || e.key !== 'Tab') return;
        if (e.target.closest && e.target.closest('.select2-container--open')) return;   // the open drop-down list lives outside the dialog
        const list = fields(d);
        if (!list.length) return;
        const first = list[0], last = list[list.length - 1], inside = d.contains(document.activeElement);
        if (e.shiftKey && (!inside || document.activeElement === first)) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && (!inside || document.activeElement === last)) { e.preventDefault(); first.focus(); }
    }, true);

    const start = () => {
        new MutationObserver(queue).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['style', 'class', 'hidden'] });
        queue();
    };
    document.body ? start() : document.addEventListener('DOMContentLoaded', start);
    document.addEventListener('livewire:navigated', () => { open.clear(); document.documentElement.classList.remove('dialog-open'); queue(); });
})();


// A horizontal menu that scrolls sideways: keeps the chosen tab in view and knows whether more is hidden on either side.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('tabStrip', () => ({
        start: false, end: false,
        init() {
            const row = this.$refs.row;
            this.$nextTick(() => {
                const on = row.querySelector('[aria-current="page"], [aria-selected="true"]');
                if (on) { const r = row.getBoundingClientRect(), o = on.getBoundingClientRect(); row.scrollLeft += o.left + o.width / 2 - (r.left + r.width / 2); }
                this.measure();
            });
            this._ro = new ResizeObserver(() => this.measure()); this._ro.observe(row);
        },
        destroy() { this._ro && this._ro.disconnect(); },
        measure() {
            const row = this.$refs.row, max = row.scrollWidth - row.clientWidth, x = Math.abs(row.scrollLeft);   // scrollLeft is negative in RTL
            this.start = x > 4; this.end = x < max - 4;
        },
        step(n) { const row = this.$refs.row, rtl = getComputedStyle(row).direction === 'rtl'; row.scrollBy({ left: n * (rtl ? -1 : 1) * row.clientWidth * 0.7, behavior: 'smooth' }); },
    }));
});


// One box for a date (and time): a small calendar in the user's calendar that opens under the box. The panel is
// placed against the screen, not the form, so a dialog that scrolls never cuts it off.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('datePick', (cal, model, withTime, opts = {}) => ({
        value: model, open: false, vy: 0, vm: 0, hh: '00', mm: '00', place: '', months: opts.months || [],
        init() {
            this.read();
            this.$watch('value', () => this.read());
            this._move = () => { if (this.open) this.position(); };
            window.addEventListener('resize', this._move); window.addEventListener('scroll', this._move, true);
        },
        destroy() { window.removeEventListener('resize', this._move); window.removeEventListener('scroll', this._move, true); },
        get day() { return this.value ? String(this.value).slice(0, 10) : ''; },
        today() { return isoDate(new Date()); },
        read() {
            const v = String(this.value || '');
            if (withTime && v.length >= 16) { this.hh = v.slice(11, 13); this.mm = v.slice(14, 16); }
            const [y, m] = calOf(cal, this.day || this.today()); this.vy = y; this.vm = m;
        },
        get label() {
            if (!this.day) return '';
            const [y, m, d] = calOf(cal, this.day), p = (n) => String(n).padStart(2, '0');
            return y + '-' + p(m) + '-' + p(d) + (withTime ? '  ' + this.hh + ':' + this.mm : '');
        },
        toggle() { this.open = !this.open; if (this.open) { this.read(); this.$nextTick(() => this.position()); } },
        position() {
            if (window.innerWidth < 640) { this.place = ''; return; }          // on a phone it is a sheet at the bottom (CSS)
            const b = this.$refs.box.getBoundingClientRect(), w = 300, h = this.$refs.panel.offsetHeight || 380;
            let left = getComputedStyle(this.$el).direction === 'rtl' ? b.right - w : b.left;
            left = Math.max(8, Math.min(left, window.innerWidth - w - 8));
            const below = window.innerHeight - b.bottom, top = below >= h + 12 || below >= b.top ? Math.min(b.bottom + 6, window.innerHeight - h - 8) : Math.max(8, b.top - h - 6);
            this.place = 'left:' + left + 'px;top:' + Math.max(8, top) + 'px;width:' + w + 'px';
        },
        step(n) { let m = this.vm + n, y = this.vy; if (m < 1) { m = 12; y--; } if (m > 12) { m = 1; y++; } this.vy = y; this.vm = m; },
        cells() {
            const first = new Date(isoOf(cal, this.vy, this.vm, 1) + 'T12:00:00'), lead = (first.getDay() + 1) % 7, out = [];
            for (let i = 0; i < lead; i++) out.push(null);
            for (let d = 1, n = monthLength(cal, this.vy, this.vm); d <= n; d++) out.push({ d, iso: isoOf(cal, this.vy, this.vm, d) });
            return out;
        },
        pick(iso) { this.value = withTime ? iso + 'T' + this.hh + ':' + this.mm : iso; if (!withTime) { this.open = false; this.$refs.box.focus(); } },
        write() { if (this.day) this.value = this.day + 'T' + this.hh + ':' + this.mm; },
        now() { const d = new Date(), p = (n) => String(n).padStart(2, '0'); this.hh = p(d.getHours()); this.mm = p(d.getMinutes()); this.value = isoDate(d) + 'T' + this.hh + ':' + this.mm; },
        clear() { this.value = ''; this.open = false; },
    }));
});

// The SQL file of the old system is sent in small pieces: no upload limit of the server is met, and when the line breaks
// only one piece is sent again. After several failures it stops, and the button goes on from the same place.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('importUpload', ({ url, token, max, piece, text }) => ({
        file: null, name: '', busy: false, sent: 0, error: '', id: '',
        get percent() { return this.file ? Math.floor((this.sent / this.file.size) * 100) : 0; },
        pick(file) {
            this.file = null; this.name = file?.name || ''; this.sent = 0; this.error = '';
            if (!file) return;
            if (!/\.(sql|txt)$/i.test(file.name)) this.error = text.type;
            else if (!file.size) this.error = text.empty;
            else if (file.size > max) this.error = text.large;
            else {
                this.file = file;
                const b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
                this.id = [...b].map((x) => x.toString(16).padStart(2, '0')).join('').replace(/^(.{8})(.{4})(.{4})(.{4})/, '$1-$2-$3-$4-');
            }
        },
        async send() {
            if (this.busy || !this.file) return;
            this.busy = true; this.error = '';
            let failures = 0;
            while (this.busy) {
                const form = new FormData();
                form.append('upload', this.id); form.append('name', this.file.name); form.append('size', this.file.size); form.append('offset', this.sent);
                form.append('piece', this.file.slice(this.sent, this.sent + piece), 'piece');
                let status = 0, answer = {};
                try {
                    const r = await fetch(url, { method: 'POST', body: form, headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, signal: AbortSignal.timeout?.(180000) });
                    status = r.status;
                    answer = await r.json().catch(() => ({}));
                } catch (e) { /* the line: tried again below */ }
                if (status === 200 && answer.url) { this.sent = this.file.size; location.href = answer.url; return; }
                if ((status === 200 || status === 409) && Number.isInteger(answer.received)) {
                    failures = status === 200 ? 0 : failures + 1;
                    this.sent = answer.received;
                    if (failures < 6) continue;
                }
                if (status === 401 || status === 419) this.error = text.session;
                else if (status === 422 || status === 403) this.error = answer.message || text.line;
                else if (++failures < 6) { await new Promise((ok) => setTimeout(ok, Math.min(1000 * 2 ** failures, 15000))); continue; }
                else this.error = answer.message && status < 500 ? answer.message : text.line;
                this.busy = false;
            }
        },
    }));
});
