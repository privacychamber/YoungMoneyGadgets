import React, { Suspense } from "react";
import Link from "next/link";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function SearchPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string }>;
}) {
  const sp = await searchParams;
  const q = (sp.q || "").trim();
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ q, limit: 100 }),
  ]);

  if (q && prodRes.products.length === 0) {
    return (
      <div className="ym-container py-14 max-w-[720px]">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-2">
          SEARCH RESULTS
        </p>
        <h1 className="text-[32px] font-extrabold tracking-[-0.03em] text-[#101010] mb-3">
          No matches for &ldquo;{q}&rdquo;
        </h1>
        <p className="text-[15px] text-[#525252] mb-6">
          Check the spelling or try a broader term such as <Link href="/search?q=airbuds" className="underline text-[#15499A]">airbuds</Link>,{" "}
          <Link href="/search?q=smart+watch" className="underline text-[#15499A]">smart watch</Link>,{" "}
          <Link href="/search?q=Fireboltt" className="underline text-[#15499A]">Fireboltt</Link>, or{" "}
          <Link href="/search?q=soundbar" className="underline text-[#15499A]">soundbar</Link>.
        </p>
        <div className="flex flex-wrap gap-2">
          <Link href="/drops" className="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center">
            Explore Fresh Drops
          </Link>
          <Link href="/under-2000" className="h-11 px-5 border border-[#101010] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center">
            Under ₹2,000
          </Link>
          <Link href="/shop" className="h-11 px-5 bg-[#F4F4F4] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center">
            All products
          </Link>
        </div>
      </div>
    );
  }

  return (
    <Suspense fallback={<div className="ym-container py-12">Searching...</div>}>
      <CatalogBrowser
        eyebrow={q ? "SEARCH RESULTS" : "SEARCH"}
        title={q ? `Results for “${q}”` : "Search YoungMoney Gadgets"}
        description="Supports model numbers, SKUs, brand aliases (airbuds, TWS, smart watch, Fireboltt), and typo tolerance."
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
      />
    </Suspense>
  );
}
