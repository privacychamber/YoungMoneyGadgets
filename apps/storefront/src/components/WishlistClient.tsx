"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Share2, Check } from "lucide-react";
import type { ProductDTO } from "@/lib/types";
import { useStore } from "@/lib/store-context";
import { ProductCard } from "./ProductCard";

export function WishlistClient({
  allProducts,
  sharedTitle,
  sharedSlugs,
}: {
  allProducts: ProductDTO[];
  sharedTitle?: string;
  sharedSlugs?: string[];
}) {
  const { wishlist } = useStore();
  const [title, setTitle] = useState("My YoungMoney Picks");
  const [shareUrl, setShareUrl] = useState("");
  const [copied, setCopied] = useState(false);

  const slugs = sharedSlugs ?? wishlist;
  const savedProducts = slugs
    .map((s) => allProducts.find((p) => p.slug === s))
    .filter(Boolean) as ProductDTO[];

  const createShareLink = async () => {
    const res = await fetch("/api/ym/wishlist", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ title, productSlugs: slugs }),
    });
    if (res.ok) {
      const data = await res.json();
      const full = `${window.location.origin}${data.shareUrl}`;
      setShareUrl(full);
      try {
        await navigator.clipboard.writeText(full);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
      } catch {}
    }
  };

  return (
    <div className="ym-container py-10 lg:py-14">
      <div className="flex flex-wrap items-end justify-between gap-4 border-b border-[#e5e5e5] pb-6 mb-8">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5">
            {sharedSlugs ? "SHARED COLLECTION" : "WISHLIST"}
          </p>
          <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010]">
            {sharedTitle || "Saved picks"} ({savedProducts.length})
          </h1>
        </div>
        {!sharedSlugs && savedProducts.length > 0 && (
          <div className="flex flex-wrap items-center gap-2">
            <input
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              aria-label="Collection title"
              className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]"
            />
            <button
              type="button"
              onClick={createShareLink}
              className="h-11 px-4 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[13px] font-bold rounded-[4px] inline-flex items-center gap-1.5 cursor-pointer"
            >
              {copied ? <Check className="w-4 h-4" /> : <Share2 className="w-4 h-4" />}
              {copied ? "Link copied" : "Share collection"}
            </button>
          </div>
        )}
      </div>

      {shareUrl && (
        <div className="mb-6 bg-[#F4F4F4] p-4 rounded-[6px] text-[13px] flex flex-wrap items-center justify-between gap-2">
          <span>Shareable link ready: <a href={shareUrl} className="font-bold text-[#15499A] underline">{shareUrl}</a></span>
        </div>
      )}

      {savedProducts.length === 0 ? (
        <div className="bg-[#F4F4F4] rounded-[6px] p-10 text-center space-y-3">
          <p className="text-[18px] font-extrabold">No saved items yet</p>
          <p className="text-[14px] text-[#525252]">Tap the heart icon on any product to build a shareable collection.</p>
          <Link href="/drops" className="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center">
            Browse Fresh Drops
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-5">
          {savedProducts.map((p) => (
            <ProductCard key={p.id} product={p} showCompare />
          ))}
        </div>
      )}
    </div>
  );
}
