"use client";

import React, { useMemo, useState } from "react";
import Link from "next/link";
import { X } from "lucide-react";
import type { ProductDTO } from "@/lib/types";
import { formatInr } from "@/lib/format";
import { useStore } from "@/lib/store-context";

export function CompareClient({
  allProducts,
  initialSlugs,
}: {
  allProducts: ProductDTO[];
  initialSlugs: string[];
}) {
  const { compare, removeCompare, toggleCompare } = useStore();
  const [diffOnly, setDiffOnly] = useState(false);

  const activeSlugs = initialSlugs.length > 0 ? initialSlugs : compare;
  const items = useMemo(
    () =>
      activeSlugs
        .map((s) => allProducts.find((p) => p.slug === s))
        .filter(Boolean) as ProductDTO[],
    [activeSlugs, allProducts]
  );

  const specKeys = useMemo(() => {
    const map = new Map<string, string>();
    for (const p of items) {
      for (const s of p.specs) {
        if (!map.has(s.key)) map.set(s.key, s.label);
      }
    }
    return Array.from(map.entries());
  }, [items]);

  const rows = useMemo(() => {
    return specKeys
      .map(([key, label]) => {
        const values = items.map((p) => {
          const found = p.specs.find((s) => s.key === key);
          return found ? `${found.value}${found.unit ? ` ${found.unit}` : ""}` : "Unknown / Not specified";
        });
        const allSame = new Set(values).size <= 1;
        return { key, label, values, allSame };
      })
      .filter((r) => !diffOnly || !r.allSame);
  }, [specKeys, items, diffOnly]);

  const quickAddPool = useMemo(() => {
    const cat = items[0]?.categorySlug;
    return allProducts.filter((p) => (!cat || p.categorySlug === cat) && !activeSlugs.includes(p.slug)).slice(0, 6);
  }, [allProducts, items, activeSlugs]);

  return (
    <div className="ym-container py-10 lg:py-14">
      <div className="flex flex-wrap items-end justify-between gap-4 border-b border-[#e5e5e5] pb-6 mb-8">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5">
            SPEC COMPARISON
          </p>
          <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010]">
            Compare side by side
          </h1>
          <p className="text-[15px] text-[#525252] mt-1">
            Missing specs are labeled explicitly as Unknown / Not specified.
          </p>
        </div>
        {items.length >= 2 && (
          <label className="inline-flex items-center gap-2 text-[14px] font-bold cursor-pointer min-h-[44px]">
            <input
              type="checkbox"
              checked={diffOnly}
              onChange={(e) => setDiffOnly(e.target.checked)}
              className="w-4 h-4 accent-[#101010]"
            />
            Differences only
          </label>
        )}
      </div>

      {items.length === 0 ? (
        <div className="bg-[#F4F4F4] rounded-[6px] p-8 space-y-5">
          <p className="text-[16px] font-bold">Select 2–4 products to compare:</p>
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            {allProducts.slice(0, 8).map((p) => (
              <button
                key={p.slug}
                type="button"
                onClick={() => toggleCompare(p.slug, p.categorySlug)}
                className="text-left bg-white border border-[#e5e5e5] hover:border-[#101010] rounded-[4px] p-3 cursor-pointer"
              >
                <div className="text-[11px] font-bold uppercase text-[#525252]">{p.categoryName}</div>
                <div className="text-[13px] font-bold line-clamp-2 my-1">{p.title}</div>
                <div className="text-[13px] font-extrabold tabular-nums">{formatInr(p.minPricePaise)}</div>
              </button>
            ))}
          </div>
        </div>
      ) : (
        <>
          <div className="overflow-x-auto border border-[#e5e5e5] rounded-[6px]">
            <table className="w-full min-w-[640px] border-collapse text-left">
              <thead>
                <tr className="border-b border-[#e5e5e5]">
                  <th className="p-4 w-[180px] text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] align-top bg-[#F4F4F4]">
                    Specification
                  </th>
                  {items.map((p) => (
                    <th key={p.slug} className="p-4 align-top border-l border-[#e5e5e5]">
                      <div className="flex justify-between items-start gap-2 mb-2">
                        <Link href={`/product/${p.slug}`} className="w-20 h-20 bg-[#F4F4F4] rounded-[4px] overflow-hidden shrink-0">
                          <img src={p.media[0]?.url} alt={p.title} className="w-full h-full object-cover" />
                        </Link>
                        <button
                          type="button"
                          onClick={() => removeCompare(p.slug)}
                          aria-label={`Remove ${p.title}`}
                          className="w-8 h-8 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer"
                        >
                          <X className="w-4 h-4" />
                        </button>
                      </div>
                      <Link href={`/product/${p.slug}`} className="text-[14px] font-extrabold text-[#101010] hover:text-[#15499A] line-clamp-2">
                        {p.title}
                      </Link>
                      <div className="text-[16px] font-extrabold text-[#101010] tabular-nums mt-1">
                        {formatInr(p.minPricePaise)}
                      </div>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-[#e5e5e5] text-[13px]">
                <tr className="bg-white">
                  <td className="p-4 font-semibold text-[#525252] bg-[#F4F4F4]">Brand / Model</td>
                  {items.map((p) => (
                    <td key={p.slug} className="p-4 border-l border-[#e5e5e5] font-semibold">
                      {p.brandName} · {p.model}
                    </td>
                  ))}
                </tr>
                <tr className="bg-white">
                  <td className="p-4 font-semibold text-[#525252] bg-[#F4F4F4]">Stock state</td>
                  {items.map((p) => (
                    <td key={p.slug} className="p-4 border-l border-[#e5e5e5] font-bold">
                      {p.availableQty > 0 ? `In stock (${p.availableQty})` : "Out of stock"}
                    </td>
                  ))}
                </tr>
                {rows.map((r) => (
                  <tr key={r.key} className="bg-white">
                    <td className="p-4 font-semibold text-[#525252] bg-[#F4F4F4]">{r.label}</td>
                    {r.values.map((val, idx) => (
                      <td
                        key={`${r.key}-${idx}`}
                        className={`p-4 border-l border-[#e5e5e5] ${
                          val.startsWith("Unknown") ? "text-[#666666] italic" : "font-bold text-[#101010]"
                        }`}
                      >
                        {val}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {items.length < 4 && quickAddPool.length > 0 && (
            <div className="mt-8">
              <h2 className="text-[14px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-3">
                Add another item from this category
              </h2>
              <div className="flex flex-wrap gap-2">
                {quickAddPool.map((p) => (
                  <button
                    key={p.slug}
                    type="button"
                    onClick={() => toggleCompare(p.slug, p.categorySlug)}
                    className="h-10 px-3 border border-[#d0d0d0] hover:border-[#101010] rounded-[4px] text-[13px] font-semibold cursor-pointer"
                  >
                    + {p.title}
                  </button>
                ))}
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}
