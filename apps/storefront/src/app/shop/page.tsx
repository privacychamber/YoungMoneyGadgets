import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function ShopPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const sp = await searchParams;
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({
      department: sp.department,
      category: sp.category,
      brand: sp.brand,
      limit: 100,
    }),
  ]);

  return (
    <Suspense fallback={<div className="ym-container py-12 text-[14px]">Loading catalog...</div>}>
      <CatalogBrowser
        eyebrow="FULL DIRECTORY"
        title={sp.department ? sp.department.replace(/-/g, " ").replace(/\b\w/g, (l) => l.toUpperCase()) : "All tech & audio"}
        description="Browse by category, narrow by brand, and inspect verified specifications on every canonical product."
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
      />
    </Suspense>
  );
}
