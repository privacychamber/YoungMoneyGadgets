import React from "react";
import { fetchProducts } from "@/lib/api";
import { WishlistClient } from "@/components/WishlistClient";

export const dynamic = "force-dynamic";

export default async function WishlistPage() {
  const { products } = await fetchProducts({ limit: 100 });
  return <WishlistClient allProducts={products} />;
}
