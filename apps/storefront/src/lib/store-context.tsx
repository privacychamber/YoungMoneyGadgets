"use client";

import React, { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";
import type { CartItem } from "./types";

interface AnalyticsEventPayload {
  event:
    | "search"
    | "view_item_list"
    | "select_item"
    | "view_item"
    | "compare_items"
    | "add_to_cart"
    | "remove_from_cart"
    | "begin_checkout"
    | "purchase"
    | "refund";
  eventId?: string;
  params?: Record<string, string | number | boolean | string[]>;
}

interface ConsentState {
  decided: boolean;
  analytics: boolean;
  marketing: boolean;
}

interface UndoToast {
  item: CartItem;
  message: string;
}

interface StoreContextValue {
  // Cart
  cart: CartItem[];
  cartCount: number;
  cartSubtotalPaise: number;
  cartOpen: boolean;
  setCartOpen: (open: boolean) => void;
  addToCart: (item: CartItem, openDrawer?: boolean) => void;
  updateCartQty: (variantId: string, quantity: number) => void;
  removeFromCart: (variantId: string) => void;
  clearCart: () => void;
  undoToast: UndoToast | null;
  undoRemove: () => void;
  dismissUndo: () => void;
  cartId: string | null;
  setCartId: (id: string | null) => void;
  couponCode: string;
  setCouponCode: (code: string) => void;

  // Wishlist
  wishlist: string[]; // product slugs
  toggleWishlist: (slug: string) => void;
  isWishlisted: (slug: string) => boolean;

  // Compare
  compare: string[]; // product slugs (max 4)
  toggleCompare: (slug: string, categorySlug?: string) => { ok: boolean; reason?: string };
  removeCompare: (slug: string) => void;
  clearCompare: () => void;
  compareCategory: string | null;

  // Recent Searches
  recentSearches: string[];
  addRecentSearch: (q: string) => void;
  clearRecentSearches: () => void;

  // Customer session (hydrated from /api/auth/me)
  customer: { id: string; email: string; firstName: string; lastName: string; phone?: string } | null;
  refreshCustomer: () => Promise<void>;

  // Consent & analytics
  consent: ConsentState;
  setConsent: (next: ConsentState) => void;
  trackEvent: (payload: AnalyticsEventPayload) => void;
}

const STORAGE_KEYS = {
  cart: "ym_cart_v1",
  cartId: "ym_cart_id_v1",
  wishlist: "ym_wishlist_v1",
  compare: "ym_compare_v1",
  compareCat: "ym_compare_cat_v1",
  recentSearches: "ym_recent_searches_v1",
  consent: "ym_consent_v1",
  coupon: "ym_coupon_v1",
};

const StoreContext = createContext<StoreContextValue | null>(null);

declare global {
  interface Window {
    dataLayer?: Record<string, unknown>[];
    ymSentPurchaseIds?: Set<string>;
  }
}

export function StoreProvider({ children }: { children: React.ReactNode }) {
  const [hydrated, setHydrated] = useState(false);
  const [cart, setCart] = useState<CartItem[]>([]);
  const [cartId, setCartIdState] = useState<string | null>(null);
  const [cartOpen, setCartOpen] = useState(false);
  const [undoToast, setUndoToast] = useState<UndoToast | null>(null);
  const undoTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const [couponCode, setCouponCodeState] = useState("");
  const [wishlist, setWishlist] = useState<string[]>([]);
  const [compare, setCompare] = useState<string[]>([]);
  const [compareCategory, setCompareCategory] = useState<string | null>(null);
  const [recentSearches, setRecentSearches] = useState<string[]>([]);
  const [customer, setCustomer] = useState<StoreContextValue["customer"]>(null);
  const [consent, setConsentState] = useState<ConsentState>({
    decided: false,
    analytics: false,
    marketing: false,
  });

  // Hydrate persisted state from localStorage safely
  useEffect(() => {
    try {
      const savedCart = localStorage.getItem(STORAGE_KEYS.cart);
      if (savedCart) setCart(JSON.parse(savedCart));
      const savedCartId = localStorage.getItem(STORAGE_KEYS.cartId);
      if (savedCartId) setCartIdState(savedCartId);
      const savedWish = localStorage.getItem(STORAGE_KEYS.wishlist);
      if (savedWish) setWishlist(JSON.parse(savedWish));
      const savedCmp = localStorage.getItem(STORAGE_KEYS.compare);
      if (savedCmp) setCompare(JSON.parse(savedCmp));
      const savedCmpCat = localStorage.getItem(STORAGE_KEYS.compareCat);
      if (savedCmpCat) setCompareCategory(savedCmpCat);
      const savedRecent = localStorage.getItem(STORAGE_KEYS.recentSearches);
      if (savedRecent) setRecentSearches(JSON.parse(savedRecent));
      const savedConsent = localStorage.getItem(STORAGE_KEYS.consent);
      if (savedConsent) setConsentState(JSON.parse(savedConsent));
      const savedCoupon = localStorage.getItem(STORAGE_KEYS.coupon);
      if (savedCoupon) setCouponCodeState(savedCoupon);
    } catch {
      // ignore storage parse failures
    } finally {
      setHydrated(true);
    }
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEYS.cart, JSON.stringify(cart));
    } catch {}
  }, [cart, hydrated]);

  useEffect(() => {
    if (!hydrated) return;
    try {
      if (cartId) localStorage.setItem(STORAGE_KEYS.cartId, cartId);
      else localStorage.removeItem(STORAGE_KEYS.cartId);
    } catch {}
  }, [cartId, hydrated]);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEYS.wishlist, JSON.stringify(wishlist));
    } catch {}
  }, [wishlist, hydrated]);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEYS.compare, JSON.stringify(compare));
      if (compareCategory) localStorage.setItem(STORAGE_KEYS.compareCat, compareCategory);
      else localStorage.removeItem(STORAGE_KEYS.compareCat);
    } catch {}
  }, [compare, compareCategory, hydrated]);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEYS.recentSearches, JSON.stringify(recentSearches));
    } catch {}
  }, [recentSearches, hydrated]);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(STORAGE_KEYS.coupon, couponCode);
    } catch {}
  }, [couponCode, hydrated]);

  const setConsent = useCallback((next: ConsentState) => {
    setConsentState(next);
    try {
      localStorage.setItem(STORAGE_KEYS.consent, JSON.stringify(next));
    } catch {}
  }, []);

  const refreshCustomer = useCallback(async () => {
    try {
      const res = await fetch("/api/store/account", { cache: "no-store" });
      if (res.ok) {
        const data = await res.json();
        setCustomer(data.customer ?? null);
      } else {
        setCustomer(null);
      }
    } catch {
      setCustomer(null);
    }
  }, []);

  useEffect(() => {
    refreshCustomer();
  }, [refreshCustomer]);

  const trackEvent = useCallback(
    (payload: AnalyticsEventPayload) => {
      if (typeof window === "undefined") return;
      if (!consent.analytics) return;

      // Deduplicate purchase events by order/eventId
      if (payload.event === "purchase" && payload.eventId) {
        if (!window.ymSentPurchaseIds) window.ymSentPurchaseIds = new Set();
        if (window.ymSentPurchaseIds.has(payload.eventId)) return;
        window.ymSentPurchaseIds.add(payload.eventId);
        try {
          const key = `ym_purchase_evt_${payload.eventId}`;
          if (sessionStorage.getItem(key)) return;
          sessionStorage.setItem(key, "1");
        } catch {}
      }

      // Never include PII in analytics payloads or URLs
      const sanitizedParams = Object.fromEntries(
        Object.entries(payload.params ?? {}).filter(
          ([k]) => !/email|phone|mobile|address|name|gstin|token|password/i.test(k)
        )
      );

      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({
        event: payload.event,
        event_id: payload.eventId ?? `${payload.event}_${Date.now()}`,
        currency: "INR",
        ...sanitizedParams,
      });
    },
    [consent.analytics]
  );

  const syncCartAddToBackend = useCallback(async (variantId: string, quantity: number) => {
    try {
      await fetch("/api/store/cart/sync", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "add", variantId, quantity }),
      });
    } catch {
      // client cart remains responsive; server checkout re-validates authoritatively
    }
  }, []);

  const addToCart = useCallback(
    (item: CartItem, openDrawer = true) => {
      setCart((prev) => {
        const existing = prev.find((i) => i.variantId === item.variantId);
        const maxQty = Math.max(1, item.availableQty);
        if (existing) {
          const nextQty = Math.min(maxQty, existing.quantity + item.quantity);
          return prev.map((i) => (i.variantId === item.variantId ? { ...i, quantity: nextQty, availableQty: item.availableQty } : i));
        }
        return [...prev, { ...item, quantity: Math.min(maxQty, item.quantity) }];
      });
      if (openDrawer) setCartOpen(true);
      trackEvent({
        event: "add_to_cart",
        params: {
          item_id: item.sku,
          item_name: item.productTitle,
          item_brand: item.brandName,
          price_paise: item.unitPricePaise,
          quantity: item.quantity,
        },
      });
      void syncCartAddToBackend(item.variantId, item.quantity);
    },
    [syncCartAddToBackend, trackEvent]
  );

  const updateCartQty = useCallback((variantId: string, quantity: number) => {
    setCart((prev) => {
      if (quantity <= 0) return prev.filter((i) => i.variantId !== variantId);
      return prev.map((i) =>
        i.variantId === variantId ? { ...i, quantity: Math.min(Math.max(1, i.availableQty), quantity) } : i
      );
    });
  }, []);

  const removeFromCart = useCallback(
    (variantId: string) => {
      setCart((prev) => {
        const target = prev.find((i) => i.variantId === variantId);
        if (target) {
          setUndoToast({ item: target, message: `Removed ${target.productTitle}` });
          if (undoTimerRef.current) clearTimeout(undoTimerRef.current);
          undoTimerRef.current = setTimeout(() => setUndoToast(null), 6000);
          trackEvent({
            event: "remove_from_cart",
            params: { item_id: target.sku, item_name: target.productTitle, quantity: target.quantity },
          });
        }
        return prev.filter((i) => i.variantId !== variantId);
      });
    },
    [trackEvent]
  );

  const undoRemove = useCallback(() => {
    if (!undoToast) return;
    const restored = undoToast.item;
    setCart((prev) => {
      if (prev.some((i) => i.variantId === restored.variantId)) return prev;
      return [...prev, restored];
    });
    setUndoToast(null);
    if (undoTimerRef.current) clearTimeout(undoTimerRef.current);
  }, [undoToast]);

  const dismissUndo = useCallback(() => {
    setUndoToast(null);
    if (undoTimerRef.current) clearTimeout(undoTimerRef.current);
  }, []);

  const clearCart = useCallback(() => {
    setCart([]);
    setCouponCodeState("");
    setCartIdState(null);
  }, []);

  const toggleWishlist = useCallback((slug: string) => {
    setWishlist((prev) => {
      const next = prev.includes(slug) ? prev.filter((s) => s !== slug) : [...prev, slug];
      // Best-effort backend persistence for authenticated users
      fetch("/api/store/wishlist", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ slugs: next }),
      }).catch(() => {});
      return next;
    });
  }, []);

  const isWishlisted = useCallback((slug: string) => wishlist.includes(slug), [wishlist]);

  const toggleCompare = useCallback(
    (slug: string, categorySlug?: string): { ok: boolean; reason?: string } => {
      if (compare.includes(slug)) {
        const next = compare.filter((s) => s !== slug);
        setCompare(next);
        if (next.length === 0) setCompareCategory(null);
        return { ok: true };
      }
      if (compare.length >= 4) {
        return { ok: false, reason: "Compare up to 4 products at a time." };
      }
      if (compare.length > 0 && compareCategory && categorySlug && categorySlug !== compareCategory) {
        return { ok: false, reason: "Compare items from the same category for accurate specs." };
      }
      setCompare((prev) => [...prev, slug]);
      if (categorySlug) setCompareCategory(categorySlug);
      return { ok: true };
    },
    [compare, compareCategory]
  );

  const removeCompare = useCallback((slug: string) => {
    setCompare((prev) => {
      const next = prev.filter((s) => s !== slug);
      if (next.length === 0) setCompareCategory(null);
      return next;
    });
  }, []);

  const clearCompare = useCallback(() => {
    setCompare([]);
    setCompareCategory(null);
  }, []);

  const addRecentSearch = useCallback((q: string) => {
    const trimmed = q.trim();
    if (!trimmed) return;
    setRecentSearches((prev) => [trimmed, ...prev.filter((item) => item.toLowerCase() !== trimmed.toLowerCase())].slice(0, 6));
  }, []);

  const clearRecentSearches = useCallback(() => setRecentSearches([]), []);

  const cartCount = useMemo(() => cart.reduce((acc, item) => acc + item.quantity, 0), [cart]);
  const cartSubtotalPaise = useMemo(() => cart.reduce((acc, item) => acc + item.unitPricePaise * item.quantity, 0), [cart]);

  const value = useMemo<StoreContextValue>(
    () => ({
      cart,
      cartCount,
      cartSubtotalPaise,
      cartOpen,
      setCartOpen,
      addToCart,
      updateCartQty,
      removeFromCart,
      clearCart,
      undoToast,
      undoRemove,
      dismissUndo,
      cartId,
      setCartId: setCartIdState,
      couponCode,
      setCouponCode: setCouponCodeState,
      wishlist,
      toggleWishlist,
      isWishlisted,
      compare,
      toggleCompare,
      removeCompare,
      clearCompare,
      compareCategory,
      recentSearches,
      addRecentSearch,
      clearRecentSearches,
      customer,
      refreshCustomer,
      consent,
      setConsent,
      trackEvent,
    }),
    [
      cart,
      cartCount,
      cartSubtotalPaise,
      cartOpen,
      addToCart,
      updateCartQty,
      removeFromCart,
      clearCart,
      undoToast,
      undoRemove,
      dismissUndo,
      cartId,
      couponCode,
      wishlist,
      toggleWishlist,
      isWishlisted,
      compare,
      toggleCompare,
      removeCompare,
      clearCompare,
      compareCategory,
      recentSearches,
      addRecentSearch,
      clearRecentSearches,
      customer,
      refreshCustomer,
      consent,
      setConsent,
      trackEvent,
    ]
  );

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>;
}

export function useStore(): StoreContextValue {
  const ctx = useContext(StoreContext);
  if (!ctx) throw new Error("useStore must be used inside StoreProvider");
  return ctx;
}
