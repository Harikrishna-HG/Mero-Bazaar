const POLL_INTERVAL = 30000;

export default (config) => ({
    open: false,
    unread: config.unread,
    items: [],
    loading: false,

    init() {
        this.timer = setInterval(() => {
            if (!document.hidden) this.poll();
        }, POLL_INTERVAL);
    },

    destroy() {
        clearInterval(this.timer);
    },

    async request(url, method = 'GET') {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
        if (!response.ok) throw new Error(response.statusText);

        return response.json();
    },

    async poll() {
        try {
            this.unread = (await this.request(config.countUrl)).unread_count;
        } catch {
            // A missed poll is retried on the next interval.
        }
    },

    async toggle() {
        this.open = !this.open;
        if (!this.open) return;

        this.loading = true;
        try {
            const { data, unread_count: unread } = await this.request(config.listUrl);
            this.items = data.slice(0, 6);
            this.unread = unread;
        } catch {
            this.items = [];
        } finally {
            this.loading = false;
        }
    },

    async markAllRead() {
        await this.request(config.readAllUrl, 'POST');
        this.unread = 0;
        this.items = this.items.map((item) => ({ ...item, read_at: item.read_at ?? true }));
    },
});
