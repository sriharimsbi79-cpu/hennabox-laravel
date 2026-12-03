// Order page (resources/views/order/create.blade.php).
// Steps, live price and the coupon check. The server works out the real
// price and times when the order is placed; this only shows them.

const STEPS = ['Shade', 'Size', 'Store & time', 'Confirm'];

export function cleanPhone(raw) {
    let d = String(raw || '').replace(/\D/g, '');
    if (d.length === 12 && d.startsWith('91')) d = d.slice(2);
    if (d.length === 11 && d.startsWith('0')) d = d.slice(1);
    return /^[6-9]\d{9}$/.test(d) ? d : null;
}

export default (cfg) => ({
    steps: STEPS,
    step: cfg.step,
    reached: cfg.step,
    who: cfg.values.who,
    shade: cfg.values.shade,
    size: cfg.values.size,
    store: cfg.values.store || '',
    soak: Number(cfg.values.soak_hours),
    service: cfg.values.apply_service === true || cfg.values.apply_service === '1',
    payment: cfg.values.payment,
    name: cfg.values.name,
    phone: cfg.values.phone,
    couponInput: cfg.values.coupon || '',
    coupon: '',
    discount: 0,
    couponMsg: '',
    couponOk: false,
    checking: false,
    busy: false,
    errors: cfg.errors || {},

    init() {
        // Coming back with a coupon typed (after sign-in or an error): check it again.
        if (this.couponInput && !this.errors.coupon) this.applyCoupon();
    },

    get price() {
        return cfg.sizes[this.size]?.price ?? 0;
    },
    get fee() {
        return this.service ? cfg.fee : 0;
    },
    get subtotal() {
        return this.price + this.fee;
    },
    get total() {
        return Math.max(0, this.subtotal - this.discount);
    },
    get storeInfo() {
        return cfg.stores[this.store] || null;
    },

    money(n) {
        return '₹' + Number(n).toLocaleString('en-IN');
    },

    go(n) {
        if (n <= this.reached && n !== this.step) this.show(n);
    },
    show(n) {
        this.step = n;
        this.reached = Math.max(this.reached, n);
        this.$nextTick(() => {
            const top = this.$refs.top;
            if (top && top.getBoundingClientRect().top < 0) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    },
    stepErrors(n) {
        const er = {};
        if (n === 1 && !this.shade) er.shade = 'Choose a hair colour shade.';
        if (n === 3 && !this.store) er.store = 'Choose a pickup store.';
        return er;
    },
    next() {
        const er = this.stepErrors(this.step);
        this.errors = { ...er };
        if (Object.keys(er).length) return;
        this.show(Math.min(this.step + 1, STEPS.length));
    },

    submit(e) {
        if (this.step < STEPS.length) {
            e.preventDefault();
            this.next();
            return;
        }
        const er = { ...this.stepErrors(1), ...this.stepErrors(3) };
        if (this.name.trim().length < 2) er.name = 'Please enter your name.';
        if (!cleanPhone(this.phone)) er.phone = 'Enter a valid 10-digit mobile number.';
        if (this.payment === 'online' && !cfg.onlineOn) er.payment = 'Online payment is not available yet. Please choose Pay at counter.';
        this.errors = er;
        if (Object.keys(er).length) {
            e.preventDefault();
            const firstStep = Math.min(...Object.keys(er).map((k) => ({ shade: 1, store: 3 })[k] ?? 4));
            this.show(firstStep);
            return;
        }
        this.busy = true;
    },

    priceChanged() {
        if (this.coupon) {
            this.coupon = '';
            this.discount = 0;
            this.couponOk = false;
            this.couponMsg = 'Price changed. Apply the coupon again.';
        }
    },

    async applyCoupon() {
        const code = this.couponInput.trim().toUpperCase();
        if (!code) return;
        this.checking = true;
        this.couponMsg = '';
        try {
            const res = await fetch(cfg.couponUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ code, size: this.size, apply_service: this.service }),
            });
            if (!res.ok) throw new Error(String(res.status));
            const r = await res.json();
            this.couponOk = r.valid;
            this.couponMsg = r.message;
            this.coupon = r.valid ? r.code : '';
            this.discount = r.valid ? r.discount : 0;
        } catch {
            this.couponOk = false;
            this.couponMsg = 'Could not check coupon. Please try again.';
        } finally {
            this.checking = false;
        }
    },

    removeCoupon() {
        this.coupon = '';
        this.discount = 0;
        this.couponInput = '';
        this.couponMsg = '';
        this.couponOk = false;
    },
});
