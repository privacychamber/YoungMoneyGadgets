import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function Under2000Page() {
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ under2k: "true", sort: "price_asc", limit: 100 }),
  ]);
  return (
    <Suspense fallback={<div className="ym-container py-12">Loading Under ₹2,000...</div>}>
      <CatalogBrowser
        eyebrow="LIVE COLLECTION"
        title="Under ₹2,000"
        description="Every listing shows its lowest qualifying in-stock variant priced strictly below ₹2,000."
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
        showUnder2kNotice
      />
    </Suspense>
  );
}
