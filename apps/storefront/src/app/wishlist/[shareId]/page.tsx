import React from "react";
import { notFound } from "next/navigation";
import { backendFetch, fetchProducts } from "@/lib/api";
import { WishlistClient } from "@/components/WishlistClient";

export const dynamic = "force-dynamic";

export default async function SharedWishlistPage({ params }: { params: Promise<{ shareId: string }> }) {
  const { shareId } = await params;
  try {
    const [wishRes, prodRes] = await Promise.all([
      backendFetch<{ wishlist: { title: string; productSlugs: string[] } }>(
        `/store/ym/wishlist?shareId=${encodeURIComponent(shareId)}`
      ),
      fetchProducts({ limit: 100 }),
    ]);
    return (
      <WishlistClient
        allProducts={prodRes.products}
        sharedTitle={wishRes.wishlist.title}
        sharedSlugs={wishRes.wishlist.productSlugs}
      />
    );
  } catch {
    notFound();
  }
}
