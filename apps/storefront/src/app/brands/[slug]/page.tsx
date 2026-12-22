import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function BrandLandingPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ brand: slug, limit: 100 }),
  ]);
  const brand = boot.brands.find((b) => b.slug === slug);

  return (
    <Suspense fallback={<div className="ym-container py-12">Loading brand...</div>}>
      <CatalogBrowser
        eyebrow={brand?.destinationType?.replace(/_/g, " ").toUpperCase() || "BRAND"}
        title={brand?.displayLabel || slug.replace(/-/g, " ")}
        description={brand?.description || "Browse canonical products and live stock from this destination."}
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
        lockedBrand={slug}
      />
    </Suspense>
  );
}
