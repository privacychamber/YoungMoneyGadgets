"use client";

import React, { useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Search,
  Heart,
  User,
  ShoppingBag,
  Menu,
  X,
  ChevronDown,
  Clock,
  ArrowRight,
} from "lucide-react";
import { Wordmark } from "./Wordmark";
import { useStore } from "@/lib/store-context";
import type { CatalogBrand, CatalogCategory, ProductDTO } from "@/lib/types";
import { formatInr } from "@/lib/format";

interface HeaderProps {
  brands: CatalogBrand[];
  categories: CatalogCategory[];
  under2kCount: number;
  quickLinks: { label: string; href: string }[];
}

export function Header({ brands, categories, under2kCount, quickLinks }: HeaderProps) {
  const router = useRouter();
  const { cartCount, setCartOpen, wishlist, recentSearches, addRecentSearch, clearRecentSearches } =
    useStore();

  const [megaOpen, setMegaOpen] = useState(false);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState("");
  const [searchFocused, setSearchFocused] = useState(false);
  const [searchResults, setSearchResults] = useState<ProductDTO[]>([]);
  const [searching, setSearching] = useState(false);
  const [headerHidden, setHeaderHidden] = useState(false);
  const lastScrollRef = useRef(0);
  const searchWrapRef = useRef<HTMLDivElement>(null);

  // Collapse header subtly on downward scroll without obscuring content
  useEffect(() => {
    const onScroll = () => {
      const y = window.scrollY;
      if (y > 140 && y > lastScrollRef.current + 10) {
        setHeaderHidden(true);
        setMegaOpen(false);
      } else if (y < lastScrollRef.current - 6 || y < 80) {
        setHeaderHidden(false);
      }
      lastScrollRef.current = y;
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  // Close search dropdown on outside click
  useEffect(() => {
    const onClick = (e: MouseEvent) => {
      if (searchWrapRef.current && !searchWrapRef.current.contains(e.target as Node)) {
        setSearchFocused(false);
      }
    };
    document.addEventListener("mousedown", onClick);
    return () => document.removeEventListener("mousedown", onClick);
  }, []);

  // Debounced live predictive search against Medusa backend
  useEffect(() => {
    const q = searchQuery.trim();
    if (!q) {
      setSearchResults([]);
      setSearching(false);
      return;
    }
    setSearching(true);
    const timer = setTimeout(async () => {
      try {
        const res = await fetch(`/api/ym/products?q=${encodeURIComponent(q)}&limit=6`);
        if (res.ok) {
          const data = await res.json();
          setSearchResults(data.products ?? []);
        }
      } catch {
        setSearchResults([]);
      } finally {
        setSearching(false);
      }
    }, 180);
    return () => clearTimeout(timer);
  }, [searchQuery]);

  const departments = useMemo(() => {
    const map = new Map<string, { name: string; slug: string; items: CatalogCategory[] }>();
    for (const c of categories) {
      const group = map.get(c.departmentSlug) ?? {
        name: c.department,
        slug: c.departmentSlug,
        items: [],
      };
      group.items.push(c);
      map.set(c.departmentSlug, group);
    }
    return Array.from(map.values());
  }, [categories]);

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const q = searchQuery.trim();
    if (!q) return;
    addRecentSearch(q);
    setSearchFocused(false);
    setMobileMenuOpen(false);
    router.push(`/search?q=${encodeURIComponent(q)}`);
  };

  return (
    <>
      <header
        className={`sticky top-0 z-40 w-full bg-white border-b border-[#e5e5e5] transition-transform duration-200 ease-out ${
          headerHidden ? "-translate-y-full" : "translate-y-0"
        }`}
      >
        <div className="ym-container">
          {/* Desktop row (~72px) & Mobile Row 1 */}
          <div className="flex items-center justify-between gap-3 h-[60px] lg:h-[72px]">
            {/* Left: Mobile menu button + Wordmark */}
            <div className="flex items-center gap-2 shrink-0">
              <button
                type="button"
                aria-label="Open navigation menu"
                onClick={() => setMobileMenuOpen(true)}
                className="lg:hidden w-11 h-11 -ml-2 flex items-center justify-center text-[#101010] rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer"
              >
                <Menu className="w-5 h-5" strokeWidth={1.75} />
              </button>
              <Link
                href="/"
                aria-label="YoungMoney Gadgets home"
                className="inline-flex items-center py-2 shrink-0"
                onClick={() => setMegaOpen(false)}
              >
                <Wordmark />
              </Link>
            </div>

            {/* Center Nav (Desktop) */}
            <nav aria-label="Primary navigation" className="hidden lg:flex items-center gap-6 shrink-0">
              <button
                type="button"
                aria-expanded={megaOpen}
                onClick={() => setMegaOpen((v) => !v)}
                className="inline-flex items-center gap-1 text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 cursor-pointer transition-colors"
              >
                Shop
                <ChevronDown
                  className={`w-4 h-4 transition-transform duration-150 ${megaOpen ? "rotate-180" : ""}`}
                  strokeWidth={1.75}
                />
              </button>
              <Link
                href="/brands"
                onClick={() => setMegaOpen(false)}
                className="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center transition-colors"
              >
                Brands
              </Link>
              <Link
                href="/drops"
                onClick={() => setMegaOpen(false)}
                className="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center transition-colors"
              >
                Drops
              </Link>
              {under2kCount > 0 && (
                <Link
                  href="/under-2000"
                  onClick={() => setMegaOpen(false)}
                  className="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center transition-colors"
                >
                  Under ₹2K
                </Link>
              )}
            </nav>

            {/* Desktop Predictive Search */}
            <div ref={searchWrapRef} className="hidden lg:block flex-1 max-w-[420px] relative mx-2">
              <form onSubmit={handleSearchSubmit} role="search" className="relative">
                <Search
                  className="w-4 h-4 text-[#525252] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                  strokeWidth={1.75}
                />
                <input
                  type="search"
                  value={searchQuery}
                  onFocus={() => setSearchFocused(true)}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="Search earbuds, watch, SKU, boAt..."
                  aria-label="Search products, brands, models, or SKUs"
                  className="w-full h-11 pl-10 pr-4 bg-[#F4F4F4] border border-transparent focus:border-[#101010] focus:bg-white rounded-[6px] text-[14px] text-[#101010] placeholder:text-[#666666] transition-colors outline-none"
                />
              </form>

              {searchFocused && (
                <div className="absolute left-0 right-0 top-[calc(100%+6px)] bg-white border border-[#e5e5e5] rounded-[6px] shadow-[0_12px_32px_rgba(16,16,16,0.08)] z-50 overflow-hidden">
                  {searchQuery.trim() === "" ? (
                    <div className="p-4">
                      {recentSearches.length > 0 && (
                        <div className="mb-3">
                          <div className="flex items-center justify-between mb-2">
                            <span className="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#525252]">
                              Recent searches
                            </span>
                            <button
                              type="button"
                              onClick={clearRecentSearches}
                              className="text-[11px] text-[#525252] underline cursor-pointer"
                            >
                              Clear
                            </button>
                          </div>
                          <div className="flex flex-wrap gap-1.5">
                            {recentSearches.map((term) => (
                              <button
                                key={term}
                                type="button"
                                onClick={() => {
                                  setSearchQuery(term);
                                  setSearchFocused(false);
                                  router.push(`/search?q=${encodeURIComponent(term)}`);
                                }}
                                className="inline-flex items-center gap-1 px-2.5 py-1.5 text-[12px] font-medium bg-[#F4F4F4] hover:bg-[#ebebeb] text-[#101010] rounded-[4px] cursor-pointer"
                              >
                                <Clock className="w-3 h-3 text-[#666666]" />
                                {term}
                              </button>
                            ))}
                          </div>
                        </div>
                      )}
                      <span className="block text-[11px] font-semibold uppercase tracking-[0.08em] text-[#525252] mb-2">
                        Popular searches
                      </span>
                      <div className="flex flex-wrap gap-1.5">
                        {["airbuds", "smart watch", "Fireboltt", "Marshall", "soundbar", "dash cam"].map(
                          (term) => (
                            <button
                              key={term}
                              type="button"
                              onClick={() => {
                                setSearchQuery(term);
                                addRecentSearch(term);
                                setSearchFocused(false);
                                router.push(`/search?q=${encodeURIComponent(term)}`);
                              }}
                              className="px-2.5 py-1.5 text-[12px] font-medium border border-[#e5e5e5] hover:border-[#101010] rounded-[4px] cursor-pointer"
                            >
                              {term}
                            </button>
                          )
                        )}
                      </div>
                    </div>
                  ) : searching ? (
                    <div className="p-4 text-[13px] text-[#525252]">Searching catalog...</div>
                  ) : searchResults.length > 0 ? (
                    <div>
                      <ul className="divide-y divide-[#f0f0f0]">
                        {searchResults.map((prod) => (
                          <li key={prod.id}>
                            <Link
                              href={`/product/${prod.slug}`}
                              onClick={() => {
                                addRecentSearch(searchQuery.trim());
                                setSearchFocused(false);
                              }}
                              className="flex items-center gap-3 p-3 hover:bg-[#F4F4F4] transition-colors"
                            >
                              <img
                                src={prod.media[0]?.url || "/images/cat-earbuds.jpg"}
                                alt={prod.title}
                                className="w-12 h-12 object-cover rounded-[4px] bg-[#F4F4F4] shrink-0"
                              />
                              <div className="min-w-0 flex-1">
                                <div className="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#525252]">
                                  {prod.brandName} · {prod.model}
                                </div>
                                <div className="text-[14px] font-bold text-[#101010] truncate">
                                  {prod.title}
                                </div>
                              </div>
                              <div className="text-[14px] font-bold text-[#101010] tabular-nums shrink-0">
                                {formatInr(prod.minPricePaise)}
                              </div>
                            </Link>
                          </li>
                        ))}
                      </ul>
                      <button
                        type="submit"
                        onClick={handleSearchSubmit}
                        className="w-full p-3 text-[13px] font-bold text-[#101010] bg-[#F4F4F4] hover:bg-[#C1FA00] flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                      >
                        View all results for &ldquo;{searchQuery.trim()}&rdquo;
                        <ArrowRight className="w-4 h-4" />
                      </button>
                    </div>
                  ) : (
                    <div className="p-4 text-[13px] text-[#525252]">
                      <p className="font-semibold text-[#101010] mb-1">
                        No matches for &ldquo;{searchQuery.trim()}&rdquo;
                      </p>
                      <p className="mb-3">Try terms like airbuds, smart watch, speaker, or browse all categories.</p>
                      <Link
                        href="/shop"
                        onClick={() => setSearchFocused(false)}
                        className="inline-flex items-center gap-1 font-bold text-[#15499A] underline"
                      >
                        Browse full catalog
                      </Link>
                    </div>
                  )}
                </div>
              )}
            </div>

            {/* Right Actions */}
            <div className="flex items-center gap-1 shrink-0">
              <Link
                href="/wishlist"
                aria-label={`Wishlist (${wishlist.length} saved)`}
                className="relative w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] text-[#101010] transition-colors"
              >
                <Heart className="w-[20px] h-[20px]" strokeWidth={1.75} />
                {wishlist.length > 0 && (
                  <span className="absolute top-1.5 right-1.5 min-w-[16px] h-[16px] px-1 rounded-[2px] bg-[#101010] text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                    {wishlist.length}
                  </span>
                )}
              </Link>
              <Link
                href="/account"
                aria-label="Account and orders"
                className="hidden sm:flex w-11 h-11 items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] text-[#101010] transition-colors"
              >
                <User className="w-[20px] h-[20px]" strokeWidth={1.75} />
              </Link>
              <button
                type="button"
                onClick={() => setCartOpen(true)}
                aria-label={`Open bag (${cartCount} items)`}
                className="relative h-11 px-2.5 flex items-center gap-1.5 rounded-[4px] hover:bg-[#F4F4F4] text-[#101010] transition-colors cursor-pointer"
              >
                <ShoppingBag className="w-[20px] h-[20px]" strokeWidth={1.75} />
                <span className="text-[13px] font-bold tabular-nums min-w-[18px] text-center">
                  {cartCount}
                </span>
              </button>
            </div>
          </div>

          {/* Mobile Row 2: Full-width search */}
          <div className="lg:hidden pb-3">
            <form onSubmit={handleSearchSubmit} role="search" className="relative">
              <Search
                className="w-4 h-4 text-[#525252] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                strokeWidth={1.75}
              />
              <input
                type="search"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Search earbuds, watch, SKU, boAt..."
                aria-label="Search products"
                className="w-full h-11 pl-10 pr-4 bg-[#F4F4F4] rounded-[6px] text-[14px] text-[#101010] placeholder:text-[#666666] outline-none focus:ring-2 focus:ring-[#101010]"
              />
            </form>
          </div>
        </div>

        {/* Desktop Shop Mega Menu */}
        {megaOpen && (
          <div
            className="hidden lg:block absolute left-0 right-0 top-full bg-white border-b border-[#e5e5e5] shadow-[0_18px_40px_rgba(16,16,16,0.08)] z-40"
            onMouseLeave={() => setMegaOpen(false)}
          >
            <div className="ym-container py-8 grid grid-cols-12 gap-8">
              {/* Departments */}
              <div className="col-span-8 grid grid-cols-3 gap-x-8 gap-y-6">
                {departments.map((dept) => (
                  <div key={dept.slug}>
                    <Link
                      href={`/shop?department=${dept.slug}`}
                      onClick={() => setMegaOpen(false)}
                      className="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] hover:text-[#101010] mb-2.5"
                    >
                      {dept.name}
                    </Link>
                    <ul className="space-y-1.5">
                      {dept.items.map((cat) => (
                        <li key={cat.slug}>
                          <Link
                            href={`/category/${cat.slug}`}
                            onClick={() => setMegaOpen(false)}
                            className="text-[14px] font-medium text-[#101010] hover:text-[#15499A] transition-colors"
                          >
                            {cat.name}
                          </Link>
                        </li>
                      ))}
                    </ul>
                  </div>
                ))}
                <div className="pt-2 border-t border-[#f0f0f0] col-span-3 flex items-center gap-6">
                  <Link href="/collections/deals" onClick={() => setMegaOpen(false)} className="text-[14px] font-bold text-[#101010] hover:text-[#15499A]">
                    Deals
                  </Link>
                  <Link href="/bundles" onClick={() => setMegaOpen(false)} className="text-[14px] font-bold text-[#101010] hover:text-[#15499A]">
                    Build Your Own Bundle
                  </Link>
                  <Link href="/reels" onClick={() => setMegaOpen(false)} className="text-[14px] font-bold text-[#101010] hover:text-[#15499A]">
                    Shoppable Reels
                  </Link>
                  <Link href="/business" onClick={() => setMegaOpen(false)} className="text-[14px] font-bold text-[#101010] hover:text-[#15499A]">
                    Business & Gifting
                  </Link>
                  <Link href="/compare" onClick={() => setMegaOpen(false)} className="text-[14px] font-bold text-[#101010] hover:text-[#15499A]">
                    Compare Products
                  </Link>
                </div>
              </div>

              {/* Separate Brand Index */}
              <div className="col-span-4 border-l border-[#e5e5e5] pl-8">
                <span className="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-3">
                  Brand index
                </span>
                <div className="grid grid-cols-2 gap-x-4 gap-y-2 mb-5">
                  {brands.filter((b) => b.destinationType !== "filtered_destination").map((b) => (
                    <Link
                      key={b.slug}
                      href={`/brands/${b.slug}`}
                      onClick={() => setMegaOpen(false)}
                      className="text-[13px] font-semibold text-[#101010] hover:text-[#15499A]"
                    >
                      {b.name}
                    </Link>
                  ))}
                </div>
                <span className="block text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2">
                  Quick links
                </span>
                <div className="flex flex-wrap gap-1.5">
                  {quickLinks.slice(0, 6).map((ql) => (
                    <Link
                      key={ql.href}
                      href={ql.href}
                      onClick={() => setMegaOpen(false)}
                      className="text-[12px] font-medium bg-[#F4F4F4] hover:bg-[#C1FA00] px-2.5 py-1 rounded-[4px] transition-colors"
                    >
                      {ql.label}
                    </Link>
                  ))}
                </div>
              </div>
            </div>
          </div>
        )}
      </header>

      {/* Mobile Navigation Drawer */}
      {mobileMenuOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex" role="dialog" aria-modal="true" aria-label="Mobile menu">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileMenuOpen(false)} />
          <div className="relative w-[86vw] max-w-[360px] bg-white h-full overflow-y-auto p-5 flex flex-col gap-6 z-10">
            <div className="flex items-center justify-between border-b border-[#e5e5e5] pb-4">
              <Wordmark size="sm" />
              <button
                type="button"
                aria-label="Close navigation menu"
                onClick={() => setMobileMenuOpen(false)}
                className="w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="flex flex-col gap-1">
              {[
                { label: "Shop All", href: "/shop" },
                { label: "Fresh Drops", href: "/drops" },
                { label: "Under ₹2,000", href: "/under-2000" },
                { label: "Brands Directory", href: "/brands" },
                { label: "Deals", href: "/collections/deals" },
                { label: "Build Your Own Bundle", href: "/bundles" },
                { label: "Shoppable Reels", href: "/reels" },
                { label: "Compare", href: "/compare" },
                { label: "Wishlist", href: "/wishlist" },
                { label: "Business & Gifting", href: "/business" },
                { label: "Track Order", href: "/track" },
                { label: "Account", href: "/account" },
              ].map((link) => (
                <Link
                  key={link.href}
                  href={link.href}
                  onClick={() => setMobileMenuOpen(false)}
                  className="min-h-[44px] flex items-center justify-between text-[15px] font-bold text-[#101010] border-b border-[#f4f4f4]"
                >
                  {link.label}
                  <ArrowRight className="w-4 h-4 text-[#666666]" />
                </Link>
              ))}
            </div>

            <div>
              <span className="block text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2">
                Departments
              </span>
              <div className="space-y-4">
                {departments.map((dept) => (
                  <div key={dept.slug}>
                    <div className="text-[13px] font-bold text-[#101010] mb-1">{dept.name}</div>
                    <div className="flex flex-wrap gap-1.5">
                      {dept.items.map((c) => (
                        <Link
                          key={c.slug}
                          href={`/category/${c.slug}`}
                          onClick={() => setMobileMenuOpen(false)}
                          className="text-[12px] bg-[#F4F4F4] px-2.5 py-1.5 rounded-[4px]"
                        >
                          {c.name}
                        </Link>
                      ))}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
