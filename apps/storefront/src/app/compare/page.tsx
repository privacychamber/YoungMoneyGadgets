import React from "react";
import { fetchProducts } from "@/lib/api";
import { CompareClient } from "@/components/CompareClient";

export const dynamic = "force-dynamic";

export default async function ComparePage({
  searchParams,
}: {
  searchParams: Promise<{ slugs?: string }>;
}) {
  const sp = await searchParams;
  const initialSlugs = (sp.slugs || "").split(",").map((s) => s.trim()).filter(Boolean);
  const { products } = await fetchProducts({ limit: 100 });
  return <CompareClient allProducts={products} initialSlugs={initialSlugs} />;
}
