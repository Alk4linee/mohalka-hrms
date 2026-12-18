import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

/**
 * Ikon Lucide: elemen <i data-lucide="nama"> diganti menjadi <svg>.
 * Jangan menaruh atribut Alpine (x-show, @click, dll.) langsung di <i>;
 * bungkus dengan <span> karena elemen <i> akan diganti.
 */
window.refreshIcons = () => createIcons({ icons });
window.Chart = Chart;
window.Alpine = Alpine;

/* Gaya default grafik agar seragam dengan identitas Mohalka */
Chart.defaults.font.family = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#6979A9';
Chart.defaults.borderColor = 'rgba(185, 200, 232, 0.45)';
Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(38, 52, 91, 0.92)';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 10;

/* Angka statistik yang naik perlahan dari 0 ke nilai target */
Alpine.data('counter', (target = 0, duration = 1200) => ({
    current: 0,
    init() {
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            this.current = Math.round(target * eased);
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };
        requestAnimationFrame(step);
    },
    get formatted() {
        return this.current.toLocaleString('id-ID');
    },
}));

/* Notifikasi toast global: Alpine.store('toast').push('success', 'Pesan') */
Alpine.store('toast', {
    items: [],
    nextId: 1,
    push(type, message, timeout = 4500) {
        const id = this.nextId++;
        this.items.push({ id, type, message, visible: true });
        setTimeout(() => window.refreshIcons(), 0);
        setTimeout(() => this.dismiss(id), timeout);
    },
    dismiss(id) {
        const item = this.items.find((toast) => toast.id === id);
        if (item) {
            item.visible = false;
            setTimeout(() => {
                this.items = this.items.filter((toast) => toast.id !== id);
            }, 300);
        }
    },
});

/* Sidebar bisa diperkecil; pilihan disimpan di browser */
Alpine.store('sidebar', {
    collapsed: (() => {
        try {
            return localStorage.getItem('mohalka.sidebar') === 'collapsed';
        } catch {
            return false;
        }
    })(),
    mobileOpen: false,
    toggle() {
        this.collapsed = !this.collapsed;
        try {
            localStorage.setItem('mohalka.sidebar', this.collapsed ? 'collapsed' : 'expanded');
        } catch {
            /* penyimpanan browser tidak tersedia */
        }
    },
});

window.refreshIcons();
Alpine.start();
