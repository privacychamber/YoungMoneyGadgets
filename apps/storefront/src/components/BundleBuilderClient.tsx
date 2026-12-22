"use client";

import React, { useMemo, useState } from "react";
import Link from "next/link";
import { Check, ArrowRight, PackageCheck } from "lucide-react";
import type { ProductDTO } from "@/lib/types";
import { formatInr } from "@/lib/format";
import { useStore } from "@/lib/store-context";

export function BundleBuilderClient({ products }: { products: ProductDTO[] }) {
  const { addToCart } = useStore();
  const [selectedSlugs, setSelectedSlugs] = useState<string[]>([]);

  const eligible = useMemo(() => products.filter((p) => p.availableQty > 0), [products]);
  const selected = useMemo(
    () => selectedSlugs.map((s) => eligible.find((p) => p.slug === s)).filter(Boolean) as ProductDTO[],
    [selectedSlugs, eligible]
  );

  const subtotalPaise = selected.reduce((sum, p) => sum + p.minPricePaise, 0);
  const qualifies = selected.length >= 3;
  const discountPaise = qualifies ? Math.round(subtotalPaise * 0.1) : 0;
  const bundleTotal = subtotalPaise - discountPaise;

  const toggle = (slug: string) => {
    setSelectedSlugs((prev) =>
      prev.includes(slug) ? prev.filter((s) => s !== slug) : prev.length < 5 ? [...prev, slug] : prev
    );
  };

  const addBundleToBag = () => {
    if (!qualifies) return;
    for (const p of selected) {
      const v = p.variants.find((vr) => vr.availableQty > 0) ?? p.variants[0];
      if (!v) continue;
      addToCart(
        {
          variantId: v.id,
          productId: p.id,
          productSlug: p.slug,
          productTitle: p.title,
          brandName: p.brandName,
          model: p.model,
          sku: v.sku,
          variantTitle: v.title,
          image: v.image,
          unitPricePaise: v.pricePaise,
          mrpPaise: v.mrpPaise,
          quantity: 1,
          gstRatePercent: v.gstRatePercent,
          codEligible: v.codEligible,
          availableQty: v.availableQty,
          isDemo: v.isDemo,
        },
        false
      );
    }
    sessionStorage.setItem("ym_bundle_checkout", "1");
    window.location.href = "/checkout?bundle=1";
  };

  return (
    <div className="ym-container py-10 lg:py-14">
      <div className="border-b border-[#e5e5e5] pb-6 mb-8">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5">
          BUILD YOUR OWN BUNDLE
        </p>
        <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010]">
          Mix 3+ essentials. Save 10%.
        </h1>
        <p className="text-[15px] text-[#525252] mt-2 max-w-[600px]">
          Select 3 to 5 in-stock items for your campus, desk, or gym kit. The 10% bundle discount is recalculated authoritatively by the server at checkout.
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div className="lg:col-span-8 grid grid-cols-2 md:grid-cols-3 gap-4">
          {eligible.map((p) => {
            const active = selectedSlugs.includes(p.slug);
            return (
              <button
                key={p.id}
                type="button"
                onClick={() => toggle(p.slug)}
                aria-pressed={active}
                className={`text-left border rounded-[6px] overflow-hidden transition-colors cursor-pointer flex flex-col ${
                  active ? "border-[#101010] ring-2 ring-[#C1FA00]" : "border-[#e5e5e5] hover:border-[#101010]"
                }`}
              >
                <div className="relative aspect-square bg-[#F4F4F4] w-full">
                  <img src={p.media[0]?.url} alt={p.title} className="w-full h-full object-cover" />
                  <span
                    className={`absolute top-2 right-2 w-7 h-7 rounded-[4px] flex items-center justify-center ${
                      active ? "bg-[#C1FA00] text-[#101010]" : "bg-white/90 border border-[#d0d0d0]"
                    }`}
                  >
                    {active && <Check className="w-4 h-4" strokeWidth={2.5} />}
                  </span>
                </div>
                <div className="p-3 flex-1 flex flex-col">
                  <span className="text-[11px] font-bold uppercase tracking-[0.06em] text-[#525252]">
                    {p.brandName}
                  </span>
                  <span className="text-[13px] font-bold text-[#101010] line-clamp-2 mt-0.5 mb-2">
                    {p.title}
                  </span>
                  <span className="mt-auto text-[14px] font-extrabold text-[#101010] tabular-nums">
                    {formatInr(p.minPricePaise)}
                  </span>
                </div>
              </button>
            );
          })}
        </div>

        <aside className="lg:col-span-4">
          <div className="sticky top-[96px] bg-[#F4F4F4] rounded-[6px] p-6 space-y-5">
            <div className="flex items-center gap-2">
              <PackageCheck className="w-5 h-5 text-[#101010]" />
              <h2 className="text-[18px] font-extrabold">Your bundle ({selected.length}/5)</h2>
            </div>

            {selected.length === 0 ? (
              <p className="text-[13px] text-[#525252]">
                Tap any 3 products to unlock 10% off automatically.
              </p>
            ) : (
              <ul className="space-y-2 text-[13px]">
                {selected.map((p) => (
                  <li key={p.slug} className="flex items-center justify-between gap-2">
                    <span className="truncate font-semibold">{p.title}</span>
                    <span className="tabular-nums shrink-0">{formatInr(p.minPricePaise)}</span>
                  </li>
                ))}
              </ul>
            )}

            <div className="border-t border-[#d0d0d0] pt-4 space-y-1.5 text-[14px]">
              <div className="flex justify-between text-[#525252]">
                <span>Subtotal</span>
                <span className="tabular-nums">{formatInr(subtotalPaise)}</span>
              </div>
              <div className="flex justify-between text-[#15499A] font-semibold">
                <span>Bundle savings (10%)</span>
                <span className="tabular-nums">−{formatInr(discountPaise)}</span>
              </div>
              <div className="flex justify-between text-[18px] font-extrabold text-[#101010] pt-2">
                <span>Estimated total</span>
                <span className="tabular-nums">{formatInr(bundleTotal)}</span>
              </div>
            </div>

            <button
              type="button"
              disabled={!qualifies}
              onClick={addBundleToBag}
              className="w-full h-12 bg-[#C1FA00] hover:bg-[#b2e600] disabled:bg-[#d4d4d4] disabled:text-[#666666] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed"
            >
              {qualifies ? (
                <>
                  Add bundle & checkout
                  <ArrowRight className="w-4 h-4" />
                </>
              ) : (
                `Select ${3 - selected.length} more item${3 - selected.length === 1 ? "" : "s"}`
              )}
            </button>
            <Link href="/shop" className="block text-center text-[12px] font-semibold text-[#525252] underline">
              Or browse individually
            </Link>
          </div>
        </aside>
      </div>
    </div>
  );
}
