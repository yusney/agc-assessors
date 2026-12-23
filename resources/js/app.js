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

Alpine.start();
