import type { MetadataRoute } from "next";
import { fetchBootstrap, fetchProducts } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const siteUrl = process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000";
  if (process.env.ALLOW_DEMO_CATALOG === "true") {
    return [{ url: siteUrl, lastModified: new Date() }];
  }
  try {
    const [boot, prods] = await Promise.all([fetchBootstrap(), fetchProducts({ limit: 100 })]);
    return [
      { url: siteUrl, lastModified: new Date() },
      { url: `${siteUrl}/shop`, lastModified: new Date() },
      { url: `${siteUrl}/brands`, lastModified: new Date() },
      { url: `${siteUrl}/drops`, lastModified: new Date() },
      { url: `${siteUrl}/under-2000`, lastModified: new Date() },
      { url: `${siteUrl}/business`, lastModified: new Date() },
      ...boot.categories.map((c) => ({ url: `${siteUrl}/category/${c.slug}`, lastModified: new Date() })),
      ...boot.brands.map((b) => ({ url: `${siteUrl}/brands/${b.slug}`, lastModified: new Date() })),
      ...prods.products.filter((p) => !p.isDemo).map((p) => ({ url: `${siteUrl}/product/${p.slug}`, lastModified: new Date() })),
    ];
  } catch {
    return [{ url: siteUrl, lastModified: new Date() }];
  }
}
