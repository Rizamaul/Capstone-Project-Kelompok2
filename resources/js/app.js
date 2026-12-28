import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

window.Alpine = Alpine;

Alpine.data('notifBell', () => ({
    openNotif: false,
    hasUnread: false,
    init() {
        const hasNotif = this.$el.dataset.hasNotif === '1';
        const sig = this.$el.dataset.signature || '';
        if (!hasNotif || !sig) {
            this.hasUnread = false;
            return;
        }
        try {
            this.hasUnread = localStorage.getItem(this.$el.dataset.seenKey) !== sig;
        } catch {
            this.hasUnread = true;
        }
    },
    markSeen() {
        this.hasUnread = false;
        const sig = this.$el.dataset.signature || '';
        if (!sig) return;
        try {
            localStorage.setItem(this.$el.dataset.seenKey, sig);
        } catch {}
    },
    toggleNotif() {
        this.openNotif = !this.openNotif;
        if (this.openNotif) {
            this.markSeen();
        }
    },
}));

Alpine.data('portalLayout', () => ({
    sidebarCollapsed: false,
    mobileMenuOpen: false,
    init() {
        try {
            this.sidebarCollapsed = localStorage.getItem('asistin_sidebar_collapsed') === '1';
        } catch {
            this.sidebarCollapsed = false;
        }
    },
    isMobile() {
        return window.innerWidth < 768;
    },
    toggleCollapse() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        try {
            localStorage.setItem('asistin_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        } catch {}
    },
    toggleSidebar() {
        if (this.isMobile()) {
            this.mobileMenuOpen = !this.mobileMenuOpen;
            return;
        }
        this.toggleCollapse();
    },
    closeMobileMenu() {
        this.mobileMenuOpen = false;
    },
    handleSidebarClick(event) {
        if (event.target.closest('nav a, button, form')) {
            return;
        }
        if (this.isMobile()) {
            return;
        }
        this.toggleCollapse();
    },
}));

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-datepicker="date"]').forEach((el) => {
        flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            altInputClass: el.className,
            maxDate: el.getAttribute('max') || null,
            allowInput: true,
        });
    });

    document.querySelectorAll('[data-datepicker="datetime"]').forEach((el) => {
        flatpickr(el, {
            locale: Indonesian,
            enableTime: true,
            time_24hr: true,
            dateFormat: 'Y-m-d\\TH:i',
            altInput: true,
            altFormat: 'd/m/Y H:i',
            altInputClass: el.className,
            minDate: el.getAttribute('min') || null,
            allowInput: true,
        });
    });
});

Alpine.start();
