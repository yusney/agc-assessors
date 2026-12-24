import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('newsletterForm', (genericError) => ({
    accepted: false,
    showToast: false,
    isSubmitting: false,
    error: '',

    async submitForm(event) {
        event.preventDefault();
        if (!this.accepted) return;

        this.isSubmitting = true;
        this.error = '';
        const form = event.target;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });

            if (response.ok) {
                this.showToast = true;
                form.reset();
                this.accepted = false;
                setTimeout(() => (this.showToast = false), 6000);
            } else {
                // Only validation-style responses carry a message meant for visitors.
                const data = response.status === 422 ? await response.json() : {};
                this.error = data.message || genericError;
            }
        } catch {
            this.error = genericError;
        } finally {
            this.isSubmitting = false;
        }
    },
}));

Alpine.data('heroCarousel', ({ count, interval, autoplay }) => ({
    count,
    active: 0,
    previous: -1,
    playing: false,
    started: false,
    timer: null,
    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)'),

    init() {
        this.playing = autoplay && count > 1 && !this.reducedMotion.matches;
        this.onMotionChange = () => {
            if (this.reducedMotion.matches) this.playing = false;
            this.schedule();
        };
        this.reducedMotion.addEventListener('change', this.onMotionChange);
        requestAnimationFrame(() => (this.started = true));
        this.schedule();
    },

    destroy() {
        clearTimeout(this.timer);
        this.reducedMotion.removeEventListener('change', this.onMotionChange);
    },

    schedule() {
        clearTimeout(this.timer);
        if (this.playing) this.timer = setTimeout(() => this.go(this.active + 1), interval * 1000);
    },

    go(index) {
        const target = (index + this.count) % this.count;
        if (target === this.active) return;
        this.previous = this.active;
        this.active = target;
        this.schedule();
    },

    toggle() {
        this.playing = !this.playing;
        this.schedule();
    },

    // Keyboard users must not lose the focused link when the slide changes.
    pauseForKeyboard(event) {
        if (!event.target.matches(':focus-visible') || event.target.closest('[data-hc-toggle]')) return;
        this.playing = false;
        this.schedule();
    },
}));

Alpine.data('officesCarousel', (count) => ({
    atStart: true,
    atEnd: true,
    position: '',

    init() {
        new ResizeObserver(() => this.update()).observe(this.$refs.track);
    },

    // Distance between two cards, how many fit whole, and the first one in view.
    measure() {
        const track = this.$refs.track;
        const [first, second] = track.children;
        const step = second ? second.offsetLeft - first.offsetLeft : track.clientWidth;
        const visible = Math.max(1, Math.floor((track.clientWidth + step - first.offsetWidth + 1) / step));

        return { track, step, visible };
    },

    update() {
        const { track, step, visible } = this.measure();
        const end = track.scrollWidth - track.clientWidth;

        this.atStart = track.scrollLeft <= 2;
        this.atEnd = track.scrollLeft >= end - 2;

        const from = this.atEnd ? Math.max(1, count - visible + 1) : Math.round(track.scrollLeft / step) + 1;
        const to = Math.min(count, from + visible - 1);
        this.position = `${from === to ? from : `${from}–${to}`} / ${count}`;
    },

    move(direction) {
        const { track, step, visible } = this.measure();
        const index = Math.round(track.scrollLeft / step) + direction * visible;
        const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        track.scrollTo({ left: index * step, behavior: calm ? 'auto' : 'smooth' });
    },
}));

Alpine.start();
