"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Heart, Plus, Check, Scale } from "lucide-react";
import type { ProductDTO, ProductVariantDTO } from "@/lib/types";
import { computeSavingsPercent, formatInr } from "@/lib/format";
import { useStore } from "@/lib/store-context";

export function ProductCard({
  product,
  showCompare = false,
  priority = false,
}: {
  product: ProductDTO;
  showCompare?: boolean;
  priority?: boolean;
}) {
  const { addToCart, isWishlisted, toggleWishlist, compare, toggleCompare } = useStore();
  const [selectorOpen, setSelectorOpen] = useState(false);
  const [addedFlash, setAddedFlash] = useState(false);
  const [compareNotice, setCompareNotice] = useState<string | null>(null);

  const defaultVariant =
    product.variants.find((v) => v.id === product.defaultVariantId) ?? product.variants[0];
  const [selectedVariant, setSelectedVariant] = useState<ProductVariantDTO | undefined>(defaultVariant);

  const activeVariant = selectedVariant ?? defaultVariant;
  const savingsPct = activeVariant ? computeSavingsPercent(activeVariant.pricePaise, activeVariant.mrpPaise) : null;
  const wishlisted = isWishlisted(product.slug);
  const compared = compare.includes(product.slug);
  const hasMultipleVariants = product.variants.length > 1;
  const primaryMedia = product.media[0] ?? { url: activeVariant?.image ?? "/images/cat-earbuds.jpg", alt: product.title };

  const performAdd = (variant: ProductVariantDTO) => {
    if (variant.availableQty <= 0) return;
    addToCart({
      variantId: variant.id,
      productId: product.id,
      productSlug: product.slug,
      productTitle: product.title,
      brandName: product.brandName,
      model: product.model,
      sku: variant.sku,
      variantTitle: variant.title,
      color: variant.color,
      image: variant.image || primaryMedia.url,
      unitPricePaise: variant.pricePaise,
      mrpPaise: variant.mrpPaise,
      quantity: 1,
      gstRatePercent: variant.gstRatePercent,
      codEligible: variant.codEligible,
      availableQty: variant.availableQty,
      isDemo: variant.isDemo,
    });
    setAddedFlash(true);
    setSelectorOpen(false);
    setTimeout(() => setAddedFlash(false), 1400);
  };

  const handleQuickAdd = () => {
    if (!activeVariant || product.stockState === "out_of_stock") return;
    if (hasMultipleVariants && !selectorOpen) {
      setSelectorOpen(true);
      return;
    }
    performAdd(activeVariant);
  };

  const handleCompare = () => {
    const result = toggleCompare(product.slug, product.categorySlug);
    if (!result.ok && result.reason) {
      setCompareNotice(result.reason);
      setTimeout(() => setCompareNotice(null), 2600);
    }
  };

  return (
    <article className="group flex flex-col bg-white relative">
      {/* Square Neutral Studio Image */}
      <div className="relative aspect-square w-full bg-[#F4F4F4] rounded-[4px] overflow-hidden mb-3">
        <Link href={`/product/${product.slug}`} className="block w-full h-full focus-visible:outline-offset-[-2px]">
          <img
            src={activeVariant?.image || primaryMedia.url}
            alt={primaryMedia.alt || `${product.brandName} ${product.model}`}
            loading={priority ? "eager" : "lazy"}
            width={600}
            height={600}
            className="w-full h-full object-cover transition-transform duration-200 ease-out group-hover:scale-[1.03]"
          />
        </Link>

        {/* Wishlist toggle — 44px touch target */}
        <button
          type="button"
          onClick={() => toggleWishlist(product.slug)}
          aria-label={wishlisted ? `Remove ${product.title} from wishlist` : `Save ${product.title} to wishlist`}
          aria-pressed={wishlisted}
          className="absolute top-1.5 right-1.5 w-11 h-11 flex items-center justify-center rounded-[4px] bg-white/85 hover:bg-white text-[#101010] transition-colors cursor-pointer"
        >
          <Heart className={`w-[18px] h-[18px] ${wishlisted ? "fill-[#101010] stroke-[#101010]" : "stroke-[#101010]"}`} strokeWidth={1.75} />
        </button>

        {/* Minimal stock state label only when out/low */}
        {product.stockState === "out_of_stock" && (
          <span className="absolute bottom-2 left-2 bg-[#101010] text-white text-[11px] font-semibold uppercase tracking-[0.06em] px-2 py-1 rounded-[2px]">
            Out of stock
          </span>
        )}
        {product.stockState === "low_stock" && (
          <span className="absolute bottom-2 left-2 bg-white text-[#101010] border border-[#d0d0d0] text-[11px] font-semibold uppercase tracking-[0.06em] px-2 py-1 rounded-[2px]">
            Only {product.availableQty} left
          </span>
        )}

        {/* Quick-add variant selector sheet */}
        {selectorOpen && hasMultipleVariants && (
          <div
            className="absolute inset-x-0 bottom-0 bg-white/97 border-t border-[#e5e5e5] p-3 flex flex-col gap-2"
            role="dialog"
            aria-label={`Select variant for ${product.title}`}
          >
            <div className="flex items-center justify-between">
              <span className="text-[12px] font-semibold uppercase tracking-[0.06em] text-[#525252]">
                Choose variant
              </span>
              <button
                type="button"
                onClick={() => setSelectorOpen(false)}
                className="text-[12px] font-medium text-[#101010] underline underline-offset-2 min-h-[28px] px-1 cursor-pointer"
              >
                Close
              </button>
            </div>
            <div className="flex flex-wrap gap-1.5">
              {product.variants.map((variant) => {
                const disabled = variant.availableQty <= 0;
                const active = activeVariant?.id === variant.id;
                return (
                  <button
                    key={variant.id}
                    type="button"
                    disabled={disabled}
                    onClick={() => {
                      setSelectedVariant(variant);
                      performAdd(variant);
                    }}
                    className={`min-h-[36px] px-2.5 text-[12px] font-semibold rounded-[4px] border transition-colors cursor-pointer ${
                      disabled
                        ? "border-[#e5e5e5] text-[#999] line-through cursor-not-allowed bg-[#F4F4F4]"
                        : active
                        ? "border-[#101010] bg-[#101010] text-white"
                        : "border-[#d0d0d0] bg-white text-[#101010] hover:border-[#101010]"
                    }`}
                  >
                    {variant.color || variant.title}
                  </button>
                );
              })}
            </div>
          </div>
        )}
      </div>

      {/* Model / brand tracked 12px label */}
      <div className="flex items-center justify-between gap-2 mb-1">
        <span className="text-[12px] font-semibold uppercase tracking-[0.06em] text-[#525252] truncate">
          {product.brandName} · {product.model}
        </span>
        {product.isDemo && (
          <span className="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#666666] border border-[#e5e5e5] px-1.5 py-0.5 rounded-[2px] shrink-0">
            Demo
          </span>
        )}
      </div>

      {/* Product title */}
      <Link
        href={`/product/${product.slug}`}
        className="text-[15px] font-bold leading-[1.3] text-[#101010] hover:text-[#15499A] transition-colors line-clamp-2 mb-1"
      >
        {product.title}
      </Link>

      {/* One meaningful differentiator */}
      <p className="text-[13px] text-[#525252] leading-[1.35] line-clamp-1 mb-2.5">
        {product.differentiator}
      </p>

      {/* Price + verified savings + quick add */}
      <div className="mt-auto flex items-end justify-between gap-2 pt-1">
        <div className="flex flex-col min-w-0">
          <div className="flex items-baseline gap-2 flex-wrap">
            <span className="text-[16px] font-bold text-[#101010] tabular-nums">
              {activeVariant ? formatInr(activeVariant.pricePaise) : formatInr(product.minPricePaise)}
            </span>
            {savingsPct !== null && activeVariant?.mrpPaise && (
              <span className="text-[12px] text-[#666666] line-through tabular-nums">
                {formatInr(activeVariant.mrpPaise)}
              </span>
            )}
          </div>
          {savingsPct !== null && (
            <span className="text-[12px] font-semibold text-[#15499A] tabular-nums">
              Save {savingsPct}%
            </span>
          )}
        </div>

        <button
          type="button"
          onClick={handleQuickAdd}
          disabled={product.stockState === "out_of_stock"}
          aria-label={
            product.stockState === "out_of_stock"
              ? `${product.title} is out of stock`
              : hasMultipleVariants
              ? `Choose variant and add ${product.title} to bag`
              : `Add ${product.title} to bag`
          }
          className={`shrink-0 h-11 px-3 inline-flex items-center gap-1.5 text-[12px] font-bold rounded-[4px] transition-colors cursor-pointer ${
            product.stockState === "out_of_stock"
              ? "bg-[#F4F4F4] text-[#666666] cursor-not-allowed"
              : addedFlash
              ? "bg-[#101010] text-white"
              : "bg-[#F4F4F4] text-[#101010] hover:bg-[#C1FA00]"
          }`}
        >
          {addedFlash ? (
            <>
              <Check className="w-4 h-4" strokeWidth={2} />
              Added
            </>
          ) : (
            <>
              <Plus className="w-4 h-4" strokeWidth={2} />
              {hasMultipleVariants ? "Select" : "Add"}
            </>
          )}
        </button>
      </div>

      {/* Optional compare checkbox for discovery pages */}
      {showCompare && (
        <div className="mt-2 pt-2 border-t border-[#f0f0f0] flex items-center justify-between gap-2">
          <button
            type="button"
            onClick={handleCompare}
            aria-pressed={compared}
            className={`inline-flex items-center gap-1.5 text-[12px] font-semibold min-h-[36px] cursor-pointer transition-colors ${
              compared ? "text-[#15499A]" : "text-[#525252] hover:text-[#101010]"
            }`}
          >
            <Scale className="w-3.5 h-3.5" strokeWidth={1.75} />
            {compared ? "Added to compare" : "Compare"}
          </button>
          {compareNotice && <span className="text-[11px] text-[#b91c1c] font-medium">{compareNotice}</span>}
        </div>
      )}
    </article>
  );
}
