import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { createIcons, ArrowRight, ArrowUpRight, Search, UserRound, ShoppingBag, Menu, X, Sprout, Leaf, Bird, Package, ChevronDown, Mail, Phone, CircleHelp, BookOpen, Check, Copy, SlidersHorizontal } from 'lucide';
Alpine.plugin(focus);
Alpine.data('storefront', () => ({
    menuOpen: false, searchOpen: false, toast: '', timer: null,
    closePanels() { this.menuOpen = false; this.searchOpen = false; },
    notify(message) { this.toast = message; clearTimeout(this.timer); this.timer = setTimeout(() => this.toast = '', 5000); },
    async copyPhone(phone) {
        try { await navigator.clipboard.writeText(phone); this.notify('Phone number copied.'); }
        catch { this.notify('Unable to copy. Please use the phone number shown.'); }
    },
}));
window.Alpine = Alpine;
Alpine.start();
createIcons({ icons: { ArrowRight, ArrowUpRight, Search, UserRound, ShoppingBag, Menu, X, Sprout, Leaf, Bird, Package, ChevronDown, Mail, Phone, CircleHelp, BookOpen, Check, Copy, SlidersHorizontal } });
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
    }), { threshold: .08 });
    document.querySelectorAll('[data-reveal]').forEach(element => { element.classList.add('will-reveal'); observer.observe(element); });
}
