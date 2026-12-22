import type { CatalogBrand, CatalogCategory, CmsSectionDTO, ProductDTO, ReviewDTO, ServiceabilityResult, StoreSettingsDTO } from "./types";

const BACKEND_URL =
  process.env.BACKEND_INTERNAL_URL ||
  process.env.NEXT_PUBLIC_BACKEND_URL ||
  "http://localhost:9000";

const PUB_KEY =
  process.env.NEXT_PUBLIC_MEDUSA_PUBLISHABLE_KEY || "";

export interface BootstrapPayload {
  store: StoreSettingsDTO;
  brands: CatalogBrand[];
  categories: CatalogCategory[];
  cmsSections: CmsSectionDTO[];
  under2kCount: number;
  quickLinks: { label: string; href: string }[];
}

export async function backendFetch<T>(
  path: string,
  options?: RequestInit & { revalidate?: number }
): Promise<T> {
  const url = `${BACKEND_URL}${path}`;
  const headers: Record<string, string> = {
    "Content-Type": "application/json",
    ...(options?.headers as Record<string, string>),
  };
  if (PUB_KEY && path.startsWith("/store/")) {
    headers["x-publishable-api-key"] = PUB_KEY;
  }

  const res = await fetch(url, {
    ...options,
    headers,
    cache: options?.revalidate !== undefined ? undefined : "no-store",
    next: options?.revalidate !== undefined ? { revalidate: options.revalidate } : undefined,
  });

  if (!res.ok) {
    const errText = await res.text().catch(() => "");
    throw new Error(`Backend ${res.status} on ${path}: ${errText}`);
  }
  return res.json() as Promise<T>;
}

export async function fetchBootstrap(): Promise<BootstrapPayload> {
  return backendFetch<BootstrapPayload>("/store/ym/bootstrap");
}

export async function fetchProducts(params?: Record<string, string | number | boolean | undefined>): Promise<{
  products: ProductDTO[];
  total: number;
  facets: { brands: { slug: string; name: string }[]; categories: CatalogCategory[] };
  query: string;
}> {
  const qs = new URLSearchParams();
  if (params) {
    for (const [k, v] of Object.entries(params)) {
      if (v !== undefined && v !== "" && v !== false) {
        qs.set(k, String(v));
      }
    }
  }
  const suffix = qs.toString() ? `?${qs.toString()}` : "";
  return backendFetch(`/store/ym/products${suffix}`);
}

export async function fetchProductBySlug(slug: string): Promise<{
  product: ProductDTO;
  compatibleAccessories: ProductDTO[];
  relatedProducts: ProductDTO[];
  reviews: ReviewDTO[];
} | null> {
  try {
    return await backendFetch(`/store/ym/products/${encodeURIComponent(slug)}`);
  } catch {
    return null;
  }
}

export async function fetchServiceability(pincode: string): Promise<ServiceabilityResult> {
  return backendFetch(`/store/ym/serviceability?pincode=${encodeURIComponent(pincode)}`);
}
