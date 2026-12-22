import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

export default async function CategoryPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ category: slug, limit: 100 }),
  ]);
  const cat = boot.categories.find((c) => c.slug === slug);

  return (
    <Suspense fallback={<div className="ym-container py-12">Loading category...</div>}>
      <CatalogBrowser
        eyebrow={cat?.department || "CATEGORY"}
        title={cat?.name || slug.replace(/-/g, " ")}
        description={cat?.description || "Narrow by brand, price, or stock status."}
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
        lockedCategory={slug}
      />
    </Suspense>
  );
}
