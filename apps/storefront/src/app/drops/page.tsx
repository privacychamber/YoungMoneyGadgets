import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function DropsPage() {
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ collection: "new-arrivals", sort: "newest", limit: 100 }),
  ]);
  return (
    <Suspense fallback={<div className="ym-container py-12">Loading drops...</div>}>
      <CatalogBrowser
        eyebrow="FRESH DROPS"
        title="Latest arrivals"
        description="Sorted by first publication date. Falls back to curated Top Picks when no recent launches are in stock."
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
      />
    </Suspense>
  );
}
