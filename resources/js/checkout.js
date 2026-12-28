/**
 * Checkout page state. It only displays delivery options returned by the server;
 * every amount is recalculated on the server when the order is placed.
 */
export default (config) => ({
    addresses: config.addresses,
    addressId: config.addressId,
    province: config.province,
    district: config.district,
    methodId: config.methodId,
    options: [],
    loading: false,
    failed: false,
    submitting: false,
    requestId: 0,

    init() {
        this.$watch('addressId', () => this.loadOptions());
        this.$watch('province', () => this.loadOptions());
        this.loadOptions();
    },

    get destination() {
        const saved = this.addresses.find((address) => String(address.id) === String(this.addressId));

        return saved ?? { province: this.province, district: this.district };
    },

    get selectedOption() {
        return this.options.find((option) => String(option.id) === String(this.methodId)) ?? null;
    },

    async loadOptions() {
        const { province, district } = this.destination;
        if (!province) {
            this.options = [];
            return;
        }

        const request = ++this.requestId;
        this.loading = true;
        this.failed = false;

        try {
            const query = new URLSearchParams({ province, district: district ?? '' });
            const response = await fetch(`${config.url}?${query}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(response.statusText);
            const { options } = await response.json();
            // Ignore a slow reply for an address that is no longer selected.
            if (request !== this.requestId) return;
            this.options = options;
            if (!this.selectedOption) this.methodId = options[0]?.id ?? null;
        } catch {
            if (request === this.requestId) {
                this.options = [];
                this.failed = true;
            }
        } finally {
            if (request === this.requestId) this.loading = false;
        }
    },
});
