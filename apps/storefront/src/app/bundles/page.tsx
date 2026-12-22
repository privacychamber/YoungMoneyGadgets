import React from "react";
import { fetchProducts } from "@/lib/api";
import { BundleBuilderClient } from "@/components/BundleBuilderClient";

export const dynamic = "force-dynamic";

export default async function BundlesPage() {
  const prodRes = await fetchProducts({ limit: 100 });
  return <BundleBuilderClient products={prodRes.products} />;
}
