import React, { Suspense } from "react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { CatalogBrowser } from "@/components/CatalogBrowser";

export const dynamic = "force-dynamic";

const COLLECTION_COPY: Record<string, { eyebrow: string; title: string; desc: string }> = {
  featured: { eyebrow: "CURATED", title: "Featured", desc: "Key audio, wearable, and desk tech picks." },
  "new-arrivals": { eyebrow: "FRESH DROPS", title: "New arrivals", desc: "Recently published products in stock now." },
  "best-sellers": { eyebrow: "POPULAR", title: "Best sellers", desc: "Top-picked products calculated from eligible store activity." },
  deals: { eyebrow: "VERIFIED SAVINGS", title: "Deals", desc: "Products priced below verified MRP." },
  "campus-essentials": { eyebrow: "SHOP BY VIBE", title: "Campus Essentials", desc: "Built for metro rides, lectures, hostels, and library hours." },
  "gaming-desk-setups": { eyebrow: "SHOP BY VIBE", title: "Gaming & Desk Setups", desc: "Soundbars, silent mice, smart speakers, and 100W charging cables." },
  "gym-fitness-gear": { eyebrow: "SHOP BY VIBE", title: "Gym & Fitness Gear", desc: "Sweat-resistant audio and daily calling smartwatches." },
  "trending-tech": { eyebrow: "SHOP BY VIBE", title: "Trending Tech", desc: "High-interest gear across dash cams, audio, and wearables." },
};

export default async function CollectionPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const [boot, prodRes] = await Promise.all([
    fetchBootstrap(),
    fetchProducts({ collection: slug, limit: 100 }),
  ]);
  const copy = COLLECTION_COPY[slug] ?? {
    eyebrow: "COLLECTION",
    title: slug.replace(/-/g, " ").replace(/\b\w/g, (l) => l.toUpperCase()),
    desc: "Curated multi-brand electronics from YoungMoney Gadgets.",
  };

  return (
    <Suspense fallback={<div className="ym-container py-12">Loading collection...</div>}>
      <CatalogBrowser
        eyebrow={copy.eyebrow}
        title={copy.title}
        description={copy.desc}
        products={prodRes.products}
        brands={boot.brands}
        categories={boot.categories}
      />
    </Suspense>
  );
}
