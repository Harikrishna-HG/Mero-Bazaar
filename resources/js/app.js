import Alpine from 'alpinejs';
import checkout from './checkout';
import notificationBell from './notification-bell';

window.Alpine = Alpine;

Alpine.data('checkout', checkout);
Alpine.data('notificationBell', notificationBell);

Alpine.data('productPage', (images, variants) => ({
    images,
    variants,
    active: 0,
    selected: null,
    get variant() {
        return this.variants.find((option) => option.id === this.selected) ?? null;
    },
}));

Alpine.start();
