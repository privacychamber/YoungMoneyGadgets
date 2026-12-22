"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Heart,
  Scale,
  ShieldCheck,
  RotateCcw,
  Truck,
  Check,
  ZoomIn,
  X,
  Star,
  Bell,
} from "lucide-react";
import type { ProductDTO, ReviewDTO, ServiceabilityResult } from "@/lib/types";
import { computeSavingsPercent, formatInr, formatIstDate, isValidIndianPincode } from "@/lib/format";
import { useStore } from "@/lib/store-context";
import { ProductCard } from "./ProductCard";

interface ProductDetailClientProps {
  product: ProductDTO;
  compatibleAccessories: ProductDTO[];
  relatedProducts: ProductDTO[];
  initialReviews: ReviewDTO[];
}

export function ProductDetailClient({
  product,
  compatibleAccessories,
  relatedProducts,
  initialReviews,
}: ProductDetailClientProps) {
  const router = useRouter();
  const { addToCart, isWishlisted, toggleWishlist, compare, toggleCompare, trackEvent } = useStore();

  const [selectedVariantId, setSelectedVariantId] = useState(
    product.defaultVariantId || product.variants[0]?.id
  );
  const [activeImgIdx, setActiveImgIdx] = useState(0);
  const [zoomOpen, setZoomOpen] = useState(false);

  const [pincode, setPincode] = useState("400013");
  const [pinLoading, setPinLoading] = useState(false);
  const [pinResult, setPinResult] = useState<ServiceabilityResult | null>(null);
  const [pinError, setPinError] = useState("");

  const [bisEmail, setBisEmail] = useState("");
  const [bisMsg, setBisMsg] = useState("");

  const [revName, setRevName] = useState("");
  const [revEmail, setRevEmail] = useState("");
  const [revOrderNo, setRevOrderNo] = useState("");
  const [revRating, setRevRating] = useState(5);
  const [revTitle, setRevTitle] = useState("");
  const [revBody, setRevBody] = useState("");
  const [revMsg, setRevMsg] = useState("");

  const [compareMsg, setCompareMsg] = useState("");

  const activeVariant =
    product.variants.find((v) => v.id === selectedVariantId) ?? product.variants[0];
  const savingsPct = computeSavingsPercent(activeVariant.pricePaise, activeVariant.mrpPaise);
  const wishlisted = isWishlisted(product.slug);
  const compared = compare.includes(product.slug);
  const gallery =
    product.media.length > 0
      ? product.media
      : [{ url: activeVariant.image, alt: product.title }];
  const activeImg = gallery[activeImgIdx] ?? gallery[0];

  const handleAdd = (buyNow = false) => {
    if (activeVariant.availableQty <= 0) return;
    addToCart(
      {
        variantId: activeVariant.id,
        productId: product.id,
        productSlug: product.slug,
        productTitle: product.title,
        brandName: product.brandName,
        model: product.model,
        sku: activeVariant.sku,
        variantTitle: activeVariant.title,
        color: activeVariant.color,
        image: activeVariant.image || activeImg.url,
        unitPricePaise: activeVariant.pricePaise,
        mrpPaise: activeVariant.mrpPaise,
        quantity: 1,
        gstRatePercent: activeVariant.gstRatePercent,
        codEligible: activeVariant.codEligible,
        availableQty: activeVariant.availableQty,
        isDemo: activeVariant.isDemo,
      },
      !buyNow
    );
    if (buyNow) router.push("/checkout");
  };

  const checkPin = async (e: React.FormEvent) => {
    e.preventDefault();
    setPinError("");
    if (!isValidIndianPincode(pincode)) {
      setPinError("Enter a valid 6-digit Indian PIN code.");
      return;
    }
    setPinLoading(true);
    try {
      const res = await fetch(`/api/ym/serviceability?pincode=${encodeURIComponent(pincode.trim())}`);
      const data = (await res.json()) as ServiceabilityResult;
      setPinResult(data);
    } catch {
      setPinError("Could not verify PIN code right now.");
    } finally {
      setPinLoading(false);
    }
  };

  const submitBackInStock = async (e: React.FormEvent) => {
    e.preventDefault();
    const res = await fetch("/api/ym/engagement", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        type: "back_in_stock",
        productSlug: product.slug,
        variantSku: activeVariant.sku,
        email: bisEmail,
      }),
    });
    const data = await res.json();
    setBisMsg(data.message || "Subscribed.");
    if (res.ok) setBisEmail("");
  };

  const submitReview = async (e: React.FormEvent) => {
    e.preventDefault();
    const res = await fetch("/api/ym/engagement", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        type: "review",
        productSlug: product.slug,
        authorName: revName,
        email: revEmail,
        orderNumber: revOrderNo,
        rating: revRating,
        title: revTitle,
        reviewBody: revBody,
      }),
    });
    const data = await res.json();
    setRevMsg(data.message || "Submitted.");
    if (res.ok) {
      setRevName("");
      setRevEmail("");
      setRevOrderNo("");
      setRevTitle("");
      setRevBody("");
    }
  };

  React.useEffect(() => {
    trackEvent({
      event: "view_item",
      params: {
        item_id: activeVariant.sku,
        item_name: product.title,
        item_brand: product.brandName,
        price_paise: activeVariant.pricePaise,
      },
    });
  }, [activeVariant.pricePaise, activeVariant.sku, product.brandName, product.title, trackEvent]);

  return (
    <div className="ym-container py-6 lg:py-10 pb-28 lg:pb-12">
      {/* Breadcrumbs */}
      <nav aria-label="Breadcrumb" className="text-[12px] font-semibold text-[#525252] flex flex-wrap items-center gap-2 mb-6">
        <Link href="/" className="hover:text-[#101010]">Home</Link>
        <span>/</span>
        <Link href={`/category/${product.categorySlug}`} className="hover:text-[#101010]">
          {product.categoryName}
        </Link>
        <span>/</span>
        <Link href={`/brands/${product.brandSlug}`} className="hover:text-[#101010]">
          {product.brandName}
        </Link>
        <span>/</span>
        <span className="text-[#101010] truncate">{product.model}</span>
      </nav>

      {/* Main PDP Split */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
        {/* Left: Zoomable Gallery */}
        <div className="lg:col-span-7 space-y-3">
          <div className="relative aspect-square w-full bg-[#F4F4F4] rounded-[6px] overflow-hidden group">
            <img
              src={activeImg.url}
              alt={activeImg.alt || product.title}
              className="w-full h-full object-cover cursor-zoom-in"
              onClick={() => setZoomOpen(true)}
            />
            <button
              type="button"
              onClick={() => setZoomOpen(true)}
              aria-label="Zoom product image"
              className="absolute bottom-3 right-3 h-10 px-3 bg-white/90 hover:bg-white rounded-[4px] inline-flex items-center gap-1.5 text-[12px] font-bold text-[#101010] cursor-pointer"
            >
              <ZoomIn className="w-4 h-4" />
              Zoom
            </button>
          </div>
          {gallery.length > 1 && (
            <div className="flex gap-2 overflow-x-auto pb-1">
              {gallery.map((m, idx) => (
                <button
                  key={m.url + idx}
                  type="button"
                  onClick={() => setActiveImgIdx(idx)}
                  aria-label={`View image ${idx + 1}`}
                  className={`w-20 h-20 rounded-[4px] overflow-hidden border-2 shrink-0 cursor-pointer bg-[#F4F4F4] ${
                    activeImgIdx === idx ? "border-[#101010]" : "border-transparent"
                  }`}
                >
                  <img src={m.url} alt={m.alt} className="w-full h-full object-cover" />
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Right: Buy Box */}
        <div className="lg:col-span-5 space-y-6">
          <div className="space-y-2">
            <div className="flex items-center justify-between gap-2">
              <Link
                href={`/brands/${product.brandSlug}`}
                className="text-[12px] font-bold uppercase tracking-[0.1em] text-[#15499A] hover:underline"
              >
                {product.brandName} · {product.model}
              </Link>
              {product.isDemo && (
                <span className="text-[10px] font-bold uppercase tracking-[0.08em] border border-[#d0d0d0] px-2 py-0.5 rounded-[2px] text-[#525252]">
                  Demo SKU
                </span>
              )}
            </div>
            <h1 className="text-[28px] lg:text-[34px] font-extrabold tracking-[-0.03em] leading-[1.1] text-[#101010]">
              {product.title}
            </h1>
            <p className="text-[15px] text-[#525252]">{product.differentiator}</p>
            <p className="text-[12px] text-[#666666]">
              SKU: <code className="font-semibold text-[#101010]">{activeVariant.sku}</code> · HSN {activeVariant.hsnCode} · GST {activeVariant.gstRatePercent}% (incl.)
            </p>
          </div>

          {/* Price */}
          <div className="border-y border-[#e5e5e5] py-4 space-y-1">
            <div className="flex items-baseline gap-3">
              <span className="text-[32px] font-extrabold tracking-[-0.03em] text-[#101010] tabular-nums">
                {formatInr(activeVariant.pricePaise)}
              </span>
              {activeVariant.mrpPaise && activeVariant.mrpPaise > activeVariant.pricePaise && (
                <span className="text-[16px] text-[#666666] line-through tabular-nums">
                  MRP {formatInr(activeVariant.mrpPaise)}
                </span>
              )}
              {savingsPct !== null && (
                <span className="text-[13px] font-extrabold text-[#15499A] tabular-nums">
                  Save {savingsPct}%
                </span>
              )}
            </div>
            <p className="text-[12px] text-[#525252]">
              Inclusive of all taxes. GST invoice available at checkout.
            </p>
          </div>

          {/* Variant Matrix */}
          <div className="space-y-2.5">
            <div className="flex items-center justify-between text-[13px]">
              <span className="font-bold text-[#101010]">
                Finish: <span className="font-medium text-[#525252]">{activeVariant.title}</span>
              </span>
              <span
                className={`font-bold ${
                  activeVariant.availableQty === 0
                    ? "text-[#b91c1c]"
                    : activeVariant.availableQty <= 5
                    ? "text-[#92400e]"
                    : "text-[#166534]"
                }`}
              >
                {activeVariant.availableQty === 0
                  ? "Out of stock"
                  : activeVariant.availableQty <= 5
                  ? `Only ${activeVariant.availableQty} left`
                  : "In stock"}
              </span>
            </div>
            <div className="flex flex-wrap gap-2">
              {product.variants.map((v) => {
                const active = v.id === activeVariant.id;
                return (
                  <button
                    key={v.id}
                    type="button"
                    onClick={() => setSelectedVariantId(v.id)}
                    className={`h-11 px-3.5 rounded-[4px] border inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer transition-colors ${
                      active
                        ? "border-[#101010] bg-[#101010] text-white"
                        : "border-[#d0d0d0] bg-white text-[#101010] hover:border-[#101010]"
                    }`}
                  >
                    {v.colorHex && (
                      <span
                        className="w-3.5 h-3.5 rounded-full border border-white/40 shrink-0"
                        style={{ backgroundColor: v.colorHex }}
                      />
                    )}
                    <span>{v.color || v.title}</span>
                    {v.availableQty === 0 && <span className="text-[11px] opacity-70">(OOS)</span>}
                  </button>
                );
              })}
            </div>
          </div>

          {/* Primary Actions or Back-in-Stock */}
          {activeVariant.availableQty > 0 ? (
            <div className="space-y-2.5">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button
                  type="button"
                  onClick={() => handleAdd(false)}
                  className="h-12 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer transition-colors"
                >
                  Add to bag
                </button>
                <button
                  type="button"
                  onClick={() => handleAdd(true)}
                  className="h-12 bg-[#101010] hover:bg-[#262626] text-white text-[14px] font-extrabold rounded-[4px] cursor-pointer transition-colors"
                >
                  Buy now
                </button>
              </div>
              <div className="flex items-center gap-4 pt-1">
                <button
                  type="button"
                  onClick={() => toggleWishlist(product.slug)}
                  className="inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#101010] min-h-[44px] cursor-pointer"
                >
                  <Heart className={`w-4 h-4 ${wishlisted ? "fill-[#101010]" : ""}`} />
                  {wishlisted ? "Saved in wishlist" : "Save to wishlist"}
                </button>
                <button
                  type="button"
                  onClick={() => {
                    const r = toggleCompare(product.slug, product.categorySlug);
                    if (!r.ok && r.reason) setCompareMsg(r.reason);
                    else setCompareMsg("");
                  }}
                  className="inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#101010] min-h-[44px] cursor-pointer"
                >
                  <Scale className="w-4 h-4" />
                  {compared ? "Added to compare" : "Add to compare"}
                </button>
              </div>
              {compareMsg && <p className="text-[12px] text-[#b91c1c]">{compareMsg}</p>}
            </div>
          ) : (
            <form onSubmit={submitBackInStock} className="bg-[#F4F4F4] rounded-[6px] p-4 space-y-2.5">
              <p className="text-[13px] font-bold text-[#101010] flex items-center gap-1.5">
                <Bell className="w-4 h-4" /> Notify me when back in stock
              </p>
              <div className="flex gap-2">
                <input
                  type="email"
                  required
                  value={bisEmail}
                  onChange={(e) => setBisEmail(e.target.value)}
                  placeholder="you@example.com"
                  className="flex-1 h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]"
                />
                <button type="submit" className="h-11 px-4 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">
                  Notify
                </button>
              </div>
              {bisMsg && <p className="text-[12px] text-[#166534] font-semibold">{bisMsg}</p>}
            </form>
          )}

          {/* PIN code serviceability */}
          <div className="bg-[#F4F4F4] rounded-[6px] p-4 space-y-3">
            <form onSubmit={checkPin} className="space-y-2">
              <label htmlFor="pin-check" className="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                Delivery & COD check
              </label>
              <div className="flex gap-2">
                <input
                  id="pin-check"
                  type="text"
                  inputMode="numeric"
                  maxLength={6}
                  value={pincode}
                  onChange={(e) => setPincode(e.target.value.replace(/\D/g, ""))}
                  placeholder="e.g. 400013"
                  className="flex-1 h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums"
                />
                <button
                  type="submit"
                  disabled={pinLoading}
                  className="h-11 px-4 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer"
                >
                  {pinLoading ? "Checking..." : "Check"}
                </button>
              </div>
            </form>
            {pinError && <p className="text-[12px] text-[#b91c1c] font-semibold">{pinError}</p>}
            {pinResult && (
              <div className="text-[13px] space-y-1">
                <p className={`font-bold ${pinResult.serviceable ? "text-[#166534]" : "text-[#b91c1c]"}`}>
                  {pinResult.serviceable ? pinResult.etaLabel : pinResult.reason}
                </p>
                {pinResult.serviceable && (
                  <p className="text-[#525252]">
                    {pinResult.city}, {pinResult.state} ·{" "}
                    {pinResult.codAvailable && activeVariant.codEligible
                      ? "COD available (subject to cap)"
                      : "Prepaid only for this item/PIN"}
                  </p>
                )}
              </div>
            )}
          </div>

          {/* Warranty & Returns summary */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-[12px] text-[#525252]">
            <div className="flex items-start gap-2">
              <ShieldCheck className="w-4 h-4 text-[#101010] shrink-0 mt-0.5" />
              <span>{product.warrantyTerms}</span>
            </div>
            <div className="flex items-start gap-2">
              <RotateCcw className="w-4 h-4 text-[#101010] shrink-0 mt-0.5" />
              <span>{product.returnsEligibility}</span>
            </div>
            <div className="flex items-start gap-2">
              <Truck className="w-4 h-4 text-[#101010] shrink-0 mt-0.5" />
              <span>Tracked courier dispatch from Mumbai Primary Hub.</span>
            </div>
          </div>
        </div>
      </div>

      {/* Specs, Box contents, Compatibility */}
      <section className="mt-16 pt-10 border-t border-[#e5e5e5] grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div className="lg:col-span-7 space-y-4">
          <h2 className="text-[22px] font-extrabold tracking-[-0.025em]">Technical specifications</h2>
          <p className="text-[15px] text-[#525252] leading-relaxed">{product.description}</p>
          <div className="border-t border-[#e5e5e5] divide-y divide-[#e5e5e5]">
            {product.specs.map((spec) => (
              <div key={spec.key} className="grid grid-cols-2 py-3 text-[14px]">
                <span className="text-[#525252] font-medium">{spec.label}</span>
                <span className="text-[#101010] font-bold">
                  {spec.value}
                  {spec.unit ? ` ${spec.unit}` : ""}
                </span>
              </div>
            ))}
            <div className="grid grid-cols-2 py-3 text-[14px]">
              <span className="text-[#525252] font-medium">Weight (packaged)</span>
              <span className="text-[#101010] font-bold tabular-nums">{activeVariant.weightGrams} g</span>
            </div>
          </div>
        </div>

        <div className="lg:col-span-5 space-y-8">
          <div>
            <h3 className="text-[16px] font-extrabold mb-3">What&rsquo;s in the box</h3>
            <ul className="space-y-2 text-[14px] text-[#525252]">
              {product.boxContents.map((item) => (
                <li key={item} className="flex items-center gap-2">
                  <Check className="w-4 h-4 text-[#101010] shrink-0" />
                  <span>{item}</span>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <h3 className="text-[16px] font-extrabold mb-3">Compatibility</h3>
            <div className="flex flex-wrap gap-2">
              {product.compatibility.map((c) => (
                <span key={c} className="text-[12px] font-semibold bg-[#F4F4F4] px-3 py-1.5 rounded-[4px]">
                  {c}
                </span>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* Compatible accessories */}
      {compatibleAccessories.length > 0 && (
        <section className="mt-16 pt-10 border-t border-[#e5e5e5]">
          <h2 className="text-[22px] font-extrabold tracking-[-0.025em] mb-6">Compatible accessories</h2>
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-5">
            {compatibleAccessories.map((acc) => (
              <ProductCard key={acc.id} product={acc} />
            ))}
          </div>
        </section>
      )}

      {/* Quick comparison link */}
      {relatedProducts.length > 0 && (
        <section className="mt-16 pt-10 border-t border-[#e5e5e5]">
          <div className="flex items-center justify-between mb-6">
            <h2 className="text-[22px] font-extrabold tracking-[-0.025em]">Compare in {product.categoryName}</h2>
            <Link
              href={`/compare?slugs=${[product.slug, ...relatedProducts.map((r) => r.slug)].slice(0, 4).join(",")}`}
              className="text-[14px] font-bold text-[#15499A] underline"
            >
              Open side-by-side compare
            </Link>
          </div>
          <div className="grid grid-cols-2 lg:grid-cols-3 gap-5">
            {relatedProducts.map((rp) => (
              <ProductCard key={rp.id} product={rp} showCompare />
            ))}
          </div>
        </section>
      )}

      {/* Reviews */}
      <section className="mt-16 pt-10 border-t border-[#e5e5e5] grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div className="lg:col-span-7 space-y-4">
          <h2 className="text-[22px] font-extrabold tracking-[-0.025em]">
            Customer reviews ({initialReviews.length})
          </h2>
          {initialReviews.length === 0 ? (
            <p className="text-[14px] text-[#525252] bg-[#F4F4F4] p-5 rounded-[6px]">
              No published reviews yet. We never publish placeholder or fictitious reviews — only moderated submissions appear here.
            </p>
          ) : (
            <div className="space-y-4">
              {initialReviews.map((r) => (
                <article key={r.id} className="border-b border-[#e5e5e5] pb-4 space-y-1.5">
                  <div className="flex items-center gap-2">
                    <span className="inline-flex text-[#101010]">
                      {Array.from({ length: r.rating }).map((_, i) => (
                        <Star key={i} className="w-4 h-4 fill-[#101010]" />
                      ))}
                    </span>
                    <span className="text-[13px] font-bold">{r.authorName}</span>
                    {r.verifiedPurchase && (
                      <span className="text-[11px] font-bold text-[#166534] bg-[#f0fdf4] px-1.5 py-0.5 rounded-[2px]">
                        Verified purchase
                      </span>
                    )}
                    <span className="text-[11px] text-[#666666] ml-auto">{formatIstDate(r.createdAt)}</span>
                  </div>
                  <h3 className="text-[14px] font-bold">{r.title}</h3>
                  <p className="text-[14px] text-[#525252]">{r.body}</p>
                </article>
              ))}
            </div>
          )}
        </div>

        <form onSubmit={submitReview} className="lg:col-span-5 bg-[#F4F4F4] rounded-[6px] p-5 space-y-3 h-fit">
          <h3 className="text-[16px] font-extrabold">Write a review</h3>
          <input required value={revName} onChange={(e) => setRevName(e.target.value)} placeholder="Your name" className="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <input value={revEmail} onChange={(e) => setRevEmail(e.target.value)} type="email" placeholder="Email (for verified-purchase check)" className="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <input value={revOrderNo} onChange={(e) => setRevOrderNo(e.target.value)} placeholder="Order number (optional, e.g. YM-2026-...)" className="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <select value={revRating} onChange={(e) => setRevRating(Number(e.target.value))} className="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            {[5, 4, 3, 2, 1].map((n) => (
              <option key={n} value={n}>{n} star{n > 1 ? "s" : ""}</option>
            ))}
          </select>
          <input required value={revTitle} onChange={(e) => setRevTitle(e.target.value)} placeholder="Review headline" className="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <textarea required rows={3} value={revBody} onChange={(e) => setRevBody(e.target.value)} placeholder="Share honest feedback..." className="w-full p-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <button type="submit" className="w-full h-11 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">
            Submit for moderation
          </button>
          {revMsg && <p className="text-[12px] text-[#166534] font-semibold">{revMsg}</p>}
        </form>
      </section>

      {/* Sticky mobile action bar */}
      <div className="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#e5e5e5] px-4 py-3 flex items-center justify-between gap-3">
        <div className="min-w-0">
          <div className="text-[11px] text-[#525252] truncate">{activeVariant.title}</div>
          <div className="text-[17px] font-extrabold text-[#101010] tabular-nums">
            {formatInr(activeVariant.pricePaise)}
          </div>
        </div>
        <button
          type="button"
          disabled={activeVariant.availableQty <= 0}
          onClick={() => handleAdd(false)}
          className="h-11 px-6 bg-[#C1FA00] disabled:bg-[#e5e5e5] text-[#101010] text-[14px] font-extrabold rounded-[4px] shrink-0 cursor-pointer"
        >
          {activeVariant.availableQty > 0 ? "Add to bag" : "Out of stock"}
        </button>
      </div>

      {/* Lightbox zoom modal */}
      {zoomOpen && (
        <div
          className="fixed inset-0 z-[70] bg-black/90 flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          onClick={() => setZoomOpen(false)}
        >
          <button
            type="button"
            aria-label="Close zoom"
            onClick={() => setZoomOpen(false)}
            className="absolute top-4 right-4 w-11 h-11 bg-white text-[#101010] rounded-[4px] flex items-center justify-center cursor-pointer"
          >
            <X className="w-5 h-5" />
          </button>
          <img
            src={activeImg.url}
            alt={activeImg.alt}
            className="max-h-[90vh] max-w-[90vw] object-contain rounded-[4px]"
          />
        </div>
      )}
    </div>
  );
}
