import React from "react";
import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { fetchProductBySlug } from "@/lib/api";
import { ProductDetailClient } from "@/components/ProductDetailClient";

export const dynamic = "force-dynamic";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const data = await fetchProductBySlug(slug);
  if (!data) return { title: "Product not found" };
  return {
    title: data.product.seoTitle || data.product.title,
    description: data.product.seoDescription || data.product.description.slice(0, 155),
    alternates: { canonical: `/product/${data.product.slug}` },
    robots: data.product.isDemo ? { index: false, follow: false } : { index: true, follow: true },
  };
}

export default async function ProductPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const data = await fetchProductBySlug(slug);
  if (!data) notFound();

  const { product, compatibleAccessories, relatedProducts, reviews } = data;

  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "Product",
    name: product.title,
    description: product.description,
    sku: product.variants[0]?.sku,
    brand: { "@type": "Brand", name: product.brandName },
    image: product.media.map((m) => m.url),
    offers: {
      "@type": "Offer",
      priceCurrency: "INR",
      price: (product.minPricePaise / 100).toFixed(2),
      availability:
        product.availableQty > 0
          ? "https://schema.org/InStock"
          : "https://schema.org/OutOfStock",
    },
  };

  return (
    <>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
      />
      <ProductDetailClient
        product={product}
        compatibleAccessories={compatibleAccessories}
        relatedProducts={relatedProducts}
        initialReviews={reviews}
      />
    </>
  );
}
