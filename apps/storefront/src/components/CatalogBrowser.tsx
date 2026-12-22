"use client";

import React, { useMemo, useState } from "react";
import { useRouter, usePathname, useSearchParams } from "next/navigation";
import { SlidersHorizontal, X } from "lucide-react";
import type { CatalogBrand, CatalogCategory, ProductDTO } from "@/lib/types";
import { ProductCard } from "./ProductCard";

interface CatalogBrowserProps {
  title: string;
  eyebrow?: string;
  description?: string;
  products: ProductDTO[];
  brands: CatalogBrand[];
  categories: CatalogCategory[];
  lockedBrand?: string;
  lockedCategory?: string;
  showUnder2kNotice?: boolean;
}

export function CatalogBrowser({
  title,
  eyebrow,
  description,
  products,
  brands,
  categories,
  lockedBrand,
  lockedCategory,
  showUnder2kNotice,
}: CatalogBrowserProps) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();

  const [mobileFilterOpen, setMobileFilterOpen] = useState(false);

  const selectedBrand = lockedBrand || searchParams.get("brand") || "";
  const selectedCategory = lockedCategory || searchParams.get("category") || "";
  const inStockOnly = searchParams.get("inStock") === "true";
  const ancOnly = searchParams.get("anc") === "true";
  const maxRupees = searchParams.get("maxRupees") || "";
  const sort = searchParams.get("sort") || "featured";

  const updateParam = (key: string, value: string) => {
    const next = new URLSearchParams(searchParams.toString());
    if (!value) next.delete(key);
    else next.set(key, value);
    const qs = next.toString();
    router.push(qs ? `${pathname}?${qs}` : pathname, { scroll: false });
  };

  const clearAllFilters = () => {
    router.push(pathname, { scroll: false });
  };

  const filtered = useMemo(() => {
    let list = [...products];
    if (!lockedBrand && selectedBrand) {
      list = list.filter((p) => p.brandSlug === selectedBrand);
    }
    if (!lockedCategory && selectedCategory) {
      list = list.filter((p) => p.categorySlug === selectedCategory);
    }
    if (inStockOnly) {
      list = list.filter((p) => p.availableQty > 0);
    }
    if (ancOnly) {
      list = list.filter((p) => p.hasAncVerified);
    }
    if (maxRupees) {
      const cap = Number(maxRupees) * 100;
      if (Number.isFinite(cap) && cap > 0) {
        list = list.filter((p) => p.minPricePaise <= cap);
      }
    }
    if (sort === "price_asc") list.sort((a, b) => a.minPricePaise - b.minPricePaise);
    else if (sort === "price_desc") list.sort((a, b) => b.minPricePaise - a.minPricePaise);
    else if (sort === "newest")
      list.sort((a, b) => new Date(b.firstPublishedAt).getTime() - new Date(a.firstPublishedAt).getTime());
    return list;
  }, [products, lockedBrand, lockedCategory, selectedBrand, selectedCategory, inStockOnly, ancOnly, maxRupees, sort]);

  const activeFilterCount =
    (!lockedBrand && selectedBrand ? 1 : 0) +
    (!lockedCategory && selectedCategory ? 1 : 0) +
    (inStockOnly ? 1 : 0) +
    (ancOnly ? 1 : 0) +
    (maxRupees ? 1 : 0);

  const FilterControls = () => (
    <div className="space-y-6">
      {!lockedCategory && (
        <div>
          <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">
            Category
          </h3>
          <div className="space-y-1">
            <button
              type="button"
              onClick={() => updateParam("category", "")}
              className={`block w-full text-left text-[13px] py-1.5 px-2 rounded-[4px] cursor-pointer ${
                !selectedCategory ? "bg-[#101010] text-white font-bold" : "text-[#101010] hover:bg-[#F4F4F4]"
              }`}
            >
              All categories
            </button>
            {categories.map((c) => (
              <button
                key={c.slug}
                type="button"
                onClick={() => updateParam("category", c.slug)}
                className={`flex items-center justify-between w-full text-left text-[13px] py-1.5 px-2 rounded-[4px] cursor-pointer ${
                  selectedCategory === c.slug ? "bg-[#101010] text-white font-bold" : "text-[#101010] hover:bg-[#F4F4F4]"
                }`}
              >
                <span className="truncate">{c.name}</span>
                {typeof c.productCount === "number" && (
                  <span className="text-[11px] opacity-70 tabular-nums">{c.productCount}</span>
                )}
              </button>
            ))}
          </div>
        </div>
      )}

      {!lockedBrand && (
        <div>
          <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">
            Brand
          </h3>
          <div className="flex flex-wrap gap-1.5">
            {brands
              .filter((b) => b.destinationType !== "filtered_destination")
              .map((b) => {
                const active = selectedBrand === b.slug;
                return (
                  <button
                    key={b.slug}
                    type="button"
                    onClick={() => updateParam("brand", active ? "" : b.slug)}
                    className={`min-h-[34px] px-2.5 text-[12px] font-semibold rounded-[4px] border cursor-pointer transition-colors ${
                      active
                        ? "bg-[#101010] text-white border-[#101010]"
                        : "bg-white text-[#101010] border-[#e5e5e5] hover:border-[#101010]"
                    }`}
                  >
                    {b.name}
                  </button>
                );
              })}
          </div>
        </div>
      )}

      <div>
        <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">
          Max price (₹)
        </h3>
        <div className="flex flex-wrap gap-1.5">
          {["1500", "2000", "5000", "10000"].map((cap) => (
            <button
              key={cap}
              type="button"
              onClick={() => updateParam("maxRupees", maxRupees === cap ? "" : cap)}
              className={`min-h-[34px] px-2.5 text-[12px] font-semibold rounded-[4px] border tabular-nums cursor-pointer ${
                maxRupees === cap
                  ? "bg-[#101010] text-white border-[#101010]"
                  : "bg-white text-[#101010] border-[#e5e5e5] hover:border-[#101010]"
              }`}
            >
              ≤ ₹{Number(cap).toLocaleString("en-IN")}
            </button>
          ))}
        </div>
      </div>

      <div className="space-y-2.5 pt-2 border-t border-[#e5e5e5]">
        <label className="flex items-center gap-2.5 text-[13px] font-semibold text-[#101010] cursor-pointer min-h-[36px]">
          <input
            type="checkbox"
            checked={inStockOnly}
            onChange={(e) => updateParam("inStock", e.target.checked ? "true" : "")}
            className="w-4 h-4 accent-[#101010]"
          />
          In stock only
        </label>
        <label className="flex items-center gap-2.5 text-[13px] font-semibold text-[#101010] cursor-pointer min-h-[36px]">
          <input
            type="checkbox"
            checked={ancOnly}
            onChange={(e) => updateParam("anc", e.target.checked ? "true" : "")}
            className="w-4 h-4 accent-[#101010]"
          />
          Verified ANC only
        </label>
      </div>

      {activeFilterCount > 0 && (
        <button
          type="button"
          onClick={clearAllFilters}
          className="w-full h-10 border border-[#101010] text-[13px] font-bold rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer"
        >
          Clear all ({activeFilterCount})
        </button>
      )}
    </div>
  );

  return (
    <div className="ym-container py-8 lg:py-12">
      <div className="border-b border-[#e5e5e5] pb-6 mb-8">
        {eyebrow && (
          <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5">
            {eyebrow}
          </p>
        )}
        <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010] leading-tight">
          {title}
        </h1>
        {description && (
          <p className="text-[15px] text-[#525252] mt-2 max-w-[640px]">{description}</p>
        )}
        {showUnder2kNotice && (
          <p className="mt-3 inline-block bg-[#C1FA00] text-[#101010] text-[12px] font-bold px-3 py-1 rounded-[4px]">
            Showing only in-stock variants priced strictly below ₹2,000 (200,000 paise)
          </p>
        )}
      </div>

      {/* Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div className="flex items-center gap-3">
          <button
            type="button"
            onClick={() => setMobileFilterOpen(true)}
            className="lg:hidden h-11 px-4 border border-[#101010] rounded-[4px] text-[13px] font-bold inline-flex items-center gap-2 cursor-pointer"
          >
            <SlidersHorizontal className="w-4 h-4" />
            Filters{activeFilterCount > 0 ? ` (${activeFilterCount})` : ""}
          </button>
          <span className="text-[14px] font-semibold text-[#525252] tabular-nums">
            {filtered.length} product{filtered.length === 1 ? "" : "s"}
          </span>
        </div>

        <label className="flex items-center gap-2 text-[13px] font-semibold text-[#525252]">
          <span className="hidden sm:inline">Sort</span>
          <select
            value={sort}
            onChange={(e) => updateParam("sort", e.target.value)}
            aria-label="Sort products"
            className="h-11 px-3 bg-[#F4F4F4] border border-transparent focus:border-[#101010] rounded-[4px] text-[13px] font-bold text-[#101010] cursor-pointer outline-none"
          >
            <option value="featured">Featured</option>
            <option value="newest">Newest drops</option>
            <option value="price_asc">Price: Low to high</option>
            <option value="price_desc">Price: High to low</option>
          </select>
        </label>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside className="hidden lg:block lg:col-span-3 pr-4">
          <FilterControls />
        </aside>

        <div className="lg:col-span-9">
          {filtered.length === 0 ? (
            <div className="bg-[#F4F4F4] rounded-[6px] p-10 text-center space-y-3">
              <p className="text-[18px] font-extrabold text-[#101010]">No matching products</p>
              <p className="text-[14px] text-[#525252]">
                Adjust your filters or explore the full catalog.
              </p>
              <button
                type="button"
                onClick={clearAllFilters}
                className="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] cursor-pointer"
              >
                Clear filters
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-8 lg:gap-x-6">
              {filtered.map((prod) => (
                <ProductCard key={prod.id} product={prod} showCompare />
              ))}
            </div>
          )}
        </div>
      </div>

      {/* Mobile Filter Sheet */}
      {mobileFilterOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex flex-col justify-end" role="dialog" aria-modal="true" aria-label="Filter products">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileFilterOpen(false)} />
          <div className="relative z-10 bg-white max-h-[82vh] rounded-t-[8px] flex flex-col overflow-hidden">
            <div className="flex items-center justify-between px-5 py-4 border-b border-[#e5e5e5]">
              <h2 className="text-[16px] font-extrabold">Filters ({filtered.length} results)</h2>
              <button
                type="button"
                aria-label="Close filters"
                onClick={() => setMobileFilterOpen(false)}
                className="w-11 h-11 flex items-center justify-center rounded-[4px] cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            <div className="p-5 overflow-y-auto flex-1">
              <FilterControls />
            </div>
            <div className="p-4 border-t border-[#e5e5e5] flex gap-2 bg-white">
              <button
                type="button"
                onClick={() => {
                  clearAllFilters();
                  setMobileFilterOpen(false);
                }}
                className="flex-1 h-12 border border-[#d0d0d0] text-[14px] font-bold rounded-[4px] cursor-pointer"
              >
                Clear all
              </button>
              <button
                type="button"
                onClick={() => setMobileFilterOpen(false)}
                className="flex-1 h-12 bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] cursor-pointer"
              >
                Show {filtered.length}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
