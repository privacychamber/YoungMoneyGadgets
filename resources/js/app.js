import Alpine from 'alpinejs';

window.Alpine = Alpine;

function getCsrf() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function getAnalyticsConsent() {
  try {
    const raw = localStorage.getItem('ym_consent_v3');
    return raw ? Boolean(JSON.parse(raw).analytics) : false;
  } catch {
    return false;
  }
}

window.ymTrack = function (eventName, params = {}, eventId = null) {
  if (!getAnalyticsConsent()) return;
  if (eventName === 'purchase' && eventId) {
    const key = `ym_pur_${eventId}`;
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, '1');
  }
  const clean = {};
  Object.entries(params).forEach(([k, v]) => {
    if (!/email|phone|mobile|address|name|gstin|token|password/i.test(k)) clean[k] = v;
  });
  window.dataLayer = window.dataLayer || [];
  window.dataLayer.push({ event: eventName, event_id: eventId || `${eventName}_${Date.now()}`, currency: 'INR', ...clean });
};

Alpine.store('ym', {
  cart: { items: [], count: 0, subtotal_paise: 0, free_shipping_at: 99900 },
  cartOpen: false,
  cartBusy: false,
  cartError: '',
  undoItem: null,
  undoTimer: null,
  wishlistSlugs: [],
  compareSlugs: [],
  compareNotice: '',
  recentSearches: [],
  recentlyViewed: [],
  quickView: null,
  quickViewOpen: false,
  lastFocused: null,
  consent: { decided: false, analytics: false, marketing: false },

  init() {
    try {
      this.wishlistSlugs = JSON.parse(localStorage.getItem('ym_wish_v3') || '[]');
      this.compareSlugs = JSON.parse(localStorage.getItem('ym_cmp_v3') || '[]');
      this.recentSearches = JSON.parse(localStorage.getItem('ym_recent_q_v3') || '[]');
      this.recentlyViewed = JSON.parse(localStorage.getItem('ym_viewed_v3') || '[]');
      const c = localStorage.getItem('ym_consent_v3');
      if (c) this.consent = JSON.parse(c);
    } catch {}
    this.fetchCart();
  },

  async fetchCart() {
    try {
      const r = await fetch('/api/cart', { headers: { Accept: 'application/json' } });
      if (r.ok) this.cart = await r.json();
    } catch {}
  },

  async addToCart(variantId, qty = 1, openDrawer = true) {
    if (this.cartBusy) return;
    const prev = JSON.parse(JSON.stringify(this.cart));
    this.cartBusy = true;
    this.cartError = '';
    try {
      const r = await fetch('/api/cart/add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), Accept: 'application/json' },
        body: JSON.stringify({ variant_id: variantId, quantity: qty }),
      });
      const data = await r.json();
      if (!r.ok) {
        this.cart = prev;
        this.cartError = data.message || 'Could not add item.';
        this.cartOpen = true;
        return;
      }
      this.cart = data;
      if (openDrawer) this.cartOpen = true;
      window.ymTrack('add_to_cart', { variant_id: variantId, quantity: qty });
    } catch {
      this.cart = prev;
      this.cartError = 'Network error. Please retry.';
    } finally {
      this.cartBusy = false;
    }
  },

  async updateQty(variantId, qty) {
    if (this.cartBusy) return;
    const prev = JSON.parse(JSON.stringify(this.cart));
    this.cartBusy = true;
    this.cartError = '';
    try {
      const r = await fetch('/api/cart/update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrf(), Accept: 'application/json' },
        body: JSON.stringify({ variant_id: variantId, quantity: qty }),
      });
      const data = await r.json();
      if (!r.ok) {
        this.cart = prev;
        this.cartError = data.message || 'Unable to update quantity.';
        return;
      }
      this.cart = data;
    } catch {
      this.cart = prev;
    } finally {
      this.cartBusy = false;
    }
  },

  async removeItem(variantId) {
    const target = this.cart.items.find((i) => i.variant_id === variantId);
    await this.updateQty(variantId, 0);
    if (target) {
      this.undoItem = target;
      clearTimeout(this.undoTimer);
      this.undoTimer = setTimeout(() => { this.undoItem = null; }, 6000);
      window.ymTrack('remove_from_cart', { sku: target.sku });
    }
  },

  async undoRemove() {
    if (!this.undoItem) return;
    const item = this.undoItem;
    this.undoItem = null;
    clearTimeout(this.undoTimer);
    await this.addToCart(item.variant_id, item.quantity, false);
  },

  toggleWishlist(slug) {
    if (this.wishlistSlugs.includes(slug)) {
      this.wishlistSlugs = this.wishlistSlugs.filter((s) => s !== slug);
    } else {
      this.wishlistSlugs = [...this.wishlistSlugs, slug];
    }
    try { localStorage.setItem('ym_wish_v3', JSON.stringify(this.wishlistSlugs)); } catch {}
  },

  hasWishlist(slug) {
    return this.wishlistSlugs.includes(slug);
  },

  toggleCompare(slug) {
    this.compareNotice = '';
    if (this.compareSlugs.includes(slug)) {
      this.compareSlugs = this.compareSlugs.filter((s) => s !== slug);
    } else if (this.compareSlugs.length >= 4) {
      this.compareNotice = 'Compare up to 4 items.';
      setTimeout(() => { this.compareNotice = ''; }, 2400);
    } else {
      this.compareSlugs = [...this.compareSlugs, slug];
    }
    try { localStorage.setItem('ym_cmp_v3', JSON.stringify(this.compareSlugs)); } catch {}
  },

  recordRecentSearch(q) {
    const t = q.trim();
    if (!t) return;
    this.recentSearches = [t, ...this.recentSearches.filter((i) => i.toLowerCase() !== t.toLowerCase())].slice(0, 6);
    try { localStorage.setItem('ym_recent_q_v3', JSON.stringify(this.recentSearches)); } catch {}
  },

  clearRecentSearches() {
    this.recentSearches = [];
    try { localStorage.removeItem('ym_recent_q_v3'); } catch {}
  },

  recordViewed(slug, title, img, priceLabel) {
    this.recentlyViewed = [{ slug, title, img, priceLabel }, ...this.recentlyViewed.filter((i) => i.slug !== slug)].slice(0, 8);
    try { localStorage.setItem('ym_viewed_v3', JSON.stringify(this.recentlyViewed)); } catch {}
  },

  clearViewed() {
    this.recentlyViewed = [];
    try { localStorage.removeItem('ym_viewed_v3'); } catch {}
  },

  setConsent(analytics, marketing) {
    this.consent = { decided: true, analytics, marketing };
    try { localStorage.setItem('ym_consent_v3', JSON.stringify(this.consent)); } catch {}
  },

  async openQuickView(slug, triggerEl = null) {
    this.lastFocused = triggerEl || document.activeElement;
    const r = await fetch(`/api/products/${encodeURIComponent(slug)}/quick-view`);
    if (r.ok) {
      this.quickView = await r.json();
      this.quickViewOpen = true;
      setTimeout(() => document.getElementById('ym-qv-close')?.focus(), 40);
    }
  },

  closeQuickView() {
    this.quickViewOpen = false;
    this.quickView = null;
    if (this.lastFocused && typeof this.lastFocused.focus === 'function') {
      this.lastFocused.focus();
    }
  },

  formatInr(paise) {
    const rupees = Math.floor(paise / 100);
    const rem = paise % 100;
    const formatted = rupees.toLocaleString('en-IN');
    return rem > 0 ? `₹${formatted}.${String(rem).padStart(2, '0')}` : `₹${formatted}`;
  },
});

Alpine.data('ymSearch', () => ({
  q: '',
  open: false,
  loading: false,
  results: [],
  controller: null,
  timer: null,
  search() {
    clearTimeout(this.timer);
    if (this.controller) this.controller.abort();
    const val = this.q.trim();
    if (!val) {
      this.results = [];
      this.loading = false;
      return;
    }
    this.loading = true;
    this.timer = setTimeout(async () => {
      this.controller = new AbortController();
      try {
        const r = await fetch(`/api/search?q=${encodeURIComponent(val)}`, { signal: this.controller.signal });
        if (r.ok) {
          const data = await r.json();
          this.results = data.products || [];
        }
      } catch (e) {
        if (e.name !== 'AbortError') this.results = [];
      } finally {
        this.loading = false;
      }
    }, 180);
  },
}));

Alpine.data('ymHeader', () => ({
  megaOpen: false,
  mobileMenuOpen: false,
  hidden: false,
  scrolled: false,
  lastY: 0,
  onScroll() {
    const y = window.scrollY;
    this.scrolled = y > 12;
    if (y > 140 && y > this.lastY + 10) {
      this.hidden = true;
      this.megaOpen = false;
    } else if (y < this.lastY - 6 || y < 80) {
      this.hidden = false;
    }
    this.lastY = y;
  },
}));

Alpine.start();

// Subtle reduced-motion-safe scroll reveal
if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
  document.querySelectorAll('.ym-reveal').forEach((el) => el.classList.add('ym-revealed'));
} else {
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('ym-revealed');
        io.unobserve(entry.target);
      }
    });
  }, { rootMargin: '0px 0px -40px 0px', threshold: 0.05 });
  document.querySelectorAll('.ym-reveal').forEach((el) => io.observe(el));
}
