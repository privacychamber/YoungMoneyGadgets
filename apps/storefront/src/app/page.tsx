import React from "react";
import Link from "next/link";
import { ArrowRight, Scale, Building2, Play } from "lucide-react";
import { fetchBootstrap, fetchProducts } from "@/lib/api";
import { ProductCard } from "@/components/ProductCard";
import type { CmsSectionDTO } from "@/lib/types";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const [bootstrap, allProductsRes] = await Promise.all([
    fetchBootstrap().catch(() => null),
    fetchProducts({ limit: 50 }).catch(() => ({ products: [], total: 0, facets: { brands: [], categories: [] }, query: "" })),
  ]);

  const sections = bootstrap?.cmsSections ?? [];
  const categories = bootstrap?.categories ?? [];
  const brands = bootstrap?.brands ?? [];
  const allProducts = allProductsRes.products;

  const HOME_CAT_ORDER = ["earbuds", "headphones", "bluetooth-speakers", "smartwatches", "power-banks", "dash-cameras"];
  const homeCategories = categories
    .filter((c) => c.showOnHomeStrip)
    .sort((a, b) => HOME_CAT_ORDER.indexOf(a.slug) - HOME_CAT_ORDER.indexOf(b.slug))
    .slice(0, 6);

  // Fresh drops prioritizing boAt earbuds, Noise watches, Portronics speakers, Qubo dash cams
  const prioritySlugs = [
    "boat-airdopes-alpha-tws-demo",
    "noise-colorfit-pulse-demo",
    "portronics-resound-20w-demo",
    "qubo-dashcam-pro-2k-demo",
  ];
  const freshDropsCandidates = allProducts.filter(
    (p) => p.collections.includes("new-arrivals") && p.availableQty > 0
  );
  const dropsSource =
    freshDropsCandidates.length > 0
      ? freshDropsCandidates
      : allProducts.filter((p) => p.isTopPick);
  const freshDrops = [...dropsSource]
    .sort((a, b) => {
      const pa = prioritySlugs.indexOf(a.slug);
      const pb = prioritySlugs.indexOf(b.slug);
      if (pa !== -1 || pb !== -1) return (pa === -1 ? 99 : pa) - (pb === -1 ? 99 : pb);
      return new Date(b.firstPublishedAt).getTime() - new Date(a.firstPublishedAt).getTime();
    })
    .slice(0, 4);

  const under2kLive = allProducts.filter((p) =>
    p.variants.some((v) => v.availableQty > 0 && v.pricePaise < 200000)
  );

  const getSection = (key: string): CmsSectionDTO | undefined =>
    sections.find((s) => s.key === key);

  const sectionOrder =
    sections.length > 0
      ? sections
      : [
          { id: "1", key: "hero", type: "hero", title: "Find your\nfrequency.", eyebrow: "THE AUDIO EDIT / 01", ctaLabel: "Shop headphones", ctaHref: "/category/headphones", desktopImage: "/images/hero-audio-edit.jpg", mobileImage: "/images/hero-audio-edit.jpg", focalPoint: "72% 28%", contrastOverlay: 32, visible: true, sortOrder: 1, status: "published", version: 1 } as CmsSectionDTO,
          { id: "2", key: "category_strip", type: "category_strip", title: "Shop by category", ctaLabel: "View all", ctaHref: "/shop", visible: true, sortOrder: 2, status: "published", version: 1 } as CmsSectionDTO,
          { id: "3", key: "fresh_drops", type: "fresh_drops", title: "Fresh drops", ctaLabel: "View all", ctaHref: "/drops", visible: true, sortOrder: 3, status: "published", version: 1 } as CmsSectionDTO,
          { id: "4", key: "under_2k_banner", type: "under_2k_banner", title: "Built to fit\nthe daily budget.", eyebrow: "STRICTLY UNDER ₹2,000", ctaLabel: "Shop Under ₹2K", ctaHref: "/under-2000", desktopImage: "/images/banner-under2k.jpg", visible: true, sortOrder: 4, status: "published", version: 1 } as CmsSectionDTO,
          { id: "5", key: "editorial_dark", type: "editorial_dark", title: "Cinema at home.", eyebrow: "HOME CINEMA", ctaLabel: "Shop soundbars", ctaHref: "/category/soundbars", desktopImage: "/images/editorial-soundbar.jpg", visible: true, sortOrder: 5, status: "published", version: 1 } as CmsSectionDTO,
          { id: "6", key: "vibe_grid", type: "vibe_grid", title: "Gear for your actual day.", visible: true, sortOrder: 6, status: "published", version: 1 } as CmsSectionDTO,
          { id: "7", key: "brands_directory", type: "brands_directory", title: "Shop by brand", ctaLabel: "All brands", ctaHref: "/brands", visible: true, sortOrder: 7, status: "published", version: 1 } as CmsSectionDTO,
          { id: "8", key: "compare_invite", type: "compare_invite", title: "Compare side by side.", ctaLabel: "Open compare", ctaHref: "/compare", visible: true, sortOrder: 8, status: "published", version: 1 } as CmsSectionDTO,
          { id: "9", key: "business_cta", type: "business_cta", title: "Tech for teams & events.", ctaLabel: "Request a business quote", ctaHref: "/business", visible: true, sortOrder: 9, status: "published", version: 1 } as CmsSectionDTO,
        ];

  return (
    <div className="w-full">
      {sectionOrder.map((sec) => {
        if (!sec.visible) return null;

        // 1. HERO
        if (sec.key === "hero") {
          const lines = (sec.title || "Find your\nfrequency.").split("\n");
          const overlayOpacity = Math.max(0.15, Math.min(0.65, (sec.contrastOverlay ?? 32) / 100));
          return (
            <section
              key={sec.key}
              className="relative w-full bg-[#15499A] overflow-hidden"
              aria-label="Featured campaign"
            >
              {/* Desktop full-bleed editorial split */}
              <div className="hidden md:block relative w-full h-[520px] lg:h-[580px]">
                <img
                  src={sec.desktopImage || "/images/hero-audio-edit.jpg"}
                  alt="Young Indian listener wearing black over-ear wireless headphones and a cobalt blue track jacket against a clear blue sky"
                  fetchPriority="high"
                  loading="eager"
                  className="absolute inset-0 w-full h-full object-cover"
                  style={{ objectPosition: sec.focalPoint || "72% 28%" }}
                />
                <div
                  className="absolute inset-0"
                  style={{
                    background: `linear-gradient(90deg, rgba(14, 53, 117, ${Math.min(0.92, overlayOpacity + 0.5)}) 0%, rgba(21, 73, 154, ${overlayOpacity + 0.15}) 42%, rgba(21, 73, 154, 0.0) 72%)`,
                  }}
                />
                <div className="relative z-10 ym-container h-full flex items-center">
                  <div className="w-[46%] max-w-[540px] text-white space-y-5">
                    {sec.eyebrow && (
                      <p className="text-[12px] font-bold uppercase tracking-[0.14em] text-white/90">
                        {sec.eyebrow}
                      </p>
                    )}
                    <h1 className="text-[52px] lg:text-[68px] font-extrabold leading-[0.98] tracking-[-0.04em]">
                      {lines.map((line, i) => (
                        <span key={i} className="block">
                          {line}
                        </span>
                      ))}
                    </h1>
                    {sec.subtitle && (
                      <p className="text-[16px] leading-[1.5] text-white/90 max-w-[420px]">
                        {sec.subtitle}
                      </p>
                    )}
                    <div className="flex items-center gap-3 pt-1">
                      <Link
                        href={sec.ctaHref || "/category/headphones"}
                        className="h-12 px-6 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2 transition-colors"
                      >
                        {sec.ctaLabel || "Shop headphones"}
                        <ArrowRight className="w-4 h-4" strokeWidth={2.25} />
                      </Link>
                      <Link
                        href="/drops"
                        className="h-12 px-5 border border-white/60 hover:border-white text-white text-[14px] font-bold rounded-[4px] inline-flex items-center transition-colors"
                      >
                        Fresh drops
                      </Link>
                    </div>
                  </div>
                </div>
              </div>

              {/* Mobile stacked composition with CTA visible on first screen */}
              <div className="md:hidden flex flex-col">
                <div className="relative w-full aspect-[4/3] max-h-[300px] overflow-hidden bg-[#15499A]">
                  <img
                    src={sec.mobileImage || sec.desktopImage || "/images/hero-audio-edit.jpg"}
                    alt="Young Indian listener wearing black over-ear wireless headphones and a cobalt blue track jacket"
                    fetchPriority="high"
                    loading="eager"
                    className="w-full h-full object-cover object-[76%_22%]"
                  />
                </div>
                <div className="px-4 py-6 bg-[#0e3575] text-white space-y-3">
                  {sec.eyebrow && (
                    <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-white/85">
                      {sec.eyebrow}
                    </p>
                  )}
                  <h1 className="text-[38px] font-extrabold leading-[1.0] tracking-[-0.04em]">
                    {lines.map((line, i) => (
                      <span key={i} className="block">
                        {line}
                      </span>
                    ))}
                  </h1>
                  <div className="flex flex-wrap items-center gap-2.5 pt-1">
                    <Link
                      href={sec.ctaHref || "/category/headphones"}
                      className="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-1.5"
                    >
                      {sec.ctaLabel || "Shop headphones"}
                      <ArrowRight className="w-4 h-4" strokeWidth={2.25} />
                    </Link>
                    <Link
                      href="/under-2000"
                      className="h-11 px-4 border border-white/50 text-white text-[14px] font-bold rounded-[4px] inline-flex items-center"
                    >
                      Under ₹2K
                    </Link>
                  </div>
                </div>
              </div>
            </section>
          );
        }

        // 2. SHOP BY CATEGORY (6 unboxed cutouts; swipeable peek on mobile)
        if (sec.key === "category_strip" && homeCategories.length > 0) {
          return (
            <section key={sec.key} className="ym-container pt-12 lg:pt-16">
              <div className="flex items-end justify-between mb-6">
                <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                  {sec.title || "Shop by category"}
                </h2>
                <Link
                  href={sec.ctaHref || "/shop"}
                  className="inline-flex items-center gap-1 text-[14px] font-bold text-[#101010] hover:text-[#15499A] min-h-[44px] shrink-0"
                >
                  {sec.ctaLabel || "View all"}
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>

              <div className="flex gap-4 overflow-x-auto ym-no-scrollbar snap-x snap-mandatory -mx-4 px-4 lg:mx-0 lg:px-0 lg:grid lg:grid-cols-6 lg:gap-5">
                {homeCategories.map((cat) => (
                  <Link
                    key={cat.slug}
                    href={`/category/${cat.slug}`}
                    className="group snap-start shrink-0 w-[40vw] sm:w-[26vw] lg:w-auto flex flex-col items-start"
                  >
                    <div className="w-full aspect-square bg-[#F4F4F4] rounded-[4px] overflow-hidden mb-2.5">
                      <img
                        src={cat.image || "/images/cat-earbuds.jpg"}
                        alt={cat.name}
                        loading="lazy"
                        width={360}
                        height={360}
                        className="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.04]"
                      />
                    </div>
                    <span className="text-[14px] font-bold text-[#101010] group-hover:text-[#15499A] transition-colors">
                      {cat.homeLabel || cat.name}
                    </span>
                  </Link>
                ))}
              </div>
            </section>
          );
        }

        // 3. FRESH DROPS (4 desktop, 2 mobile)
        if (sec.key === "fresh_drops" && freshDrops.length > 0) {
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="flex items-end justify-between mb-6">
                <div>
                  <p className="text-[11px] font-bold uppercase tracking-[0.1em] text-[#525252] mb-1">
                    {sec.eyebrow || "LATEST IN STOCK"}
                  </p>
                  <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                    {sec.title || "Fresh drops"}
                  </h2>
                </div>
                <Link
                  href={sec.ctaHref || "/drops"}
                  className="inline-flex items-center gap-1 text-[14px] font-bold text-[#101010] hover:text-[#15499A] min-h-[44px] shrink-0"
                >
                  {sec.ctaLabel || "View all"}
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
                {freshDrops.map((prod) => (
                  <ProductCard key={prod.id} product={prod} />
                ))}
              </div>
            </section>
          );
        }

        // 4. BOLD LIME UNDER ₹2,000 BANNER (hidden if empty)
        if (sec.key === "under_2k_banner" && under2kLive.length > 0) {
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="relative bg-[#C1FA00] rounded-[6px] overflow-hidden grid grid-cols-1 md:grid-cols-12 items-center">
                <div className="md:col-span-6 p-7 lg:p-12 space-y-4 z-10">
                  <p className="text-[12px] font-bold uppercase tracking-[0.12em] text-[#101010]">
                    {sec.eyebrow || "STRICTLY UNDER ₹2,000"} · {under2kLive.length} IN STOCK
                  </p>
                  <h2 className="text-[32px] lg:text-[44px] font-extrabold leading-[1.02] tracking-[-0.035em] text-[#101010]">
                    {(sec.title || "Built to fit\nthe daily budget.").split("\n").map((l, i) => (
                      <span key={i} className="block">{l}</span>
                    ))}
                  </h2>
                  {sec.subtitle && (
                    <p className="text-[15px] text-[#101010]/85 max-w-[400px] leading-relaxed">
                      {sec.subtitle}
                    </p>
                  )}
                  <div className="pt-1">
                    <Link
                      href={sec.ctaHref || "/under-2000"}
                      className="h-12 px-6 bg-[#101010] hover:bg-[#262626] text-white text-[14px] font-bold rounded-[4px] inline-flex items-center gap-2 transition-colors"
                    >
                      {sec.ctaLabel || "Shop Under ₹2K"}
                      <ArrowRight className="w-4 h-4" />
                    </Link>
                  </div>
                </div>
                <div className="md:col-span-6 h-[220px] md:h-full md:min-h-[300px] relative">
                  <img
                    src={sec.desktopImage || "/images/banner-under2k.jpg"}
                    alt="Everyday braided USB-C cable, compact earbuds case, and matte pocket power bank under ₹2,000"
                    loading="lazy"
                    className="w-full h-full object-cover object-[75%_50%]"
                  />
                </div>
              </div>
            </section>
          );
        }

        // 5. DARK EDITORIAL "CINEMA AT HOME."
        if (sec.key === "editorial_dark") {
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="relative bg-[#101010] text-white rounded-[6px] overflow-hidden min-h-[340px] lg:min-h-[420px] flex items-center">
                <img
                  src={sec.desktopImage || "/images/editorial-soundbar.jpg"}
                  alt="Matte black 2.1 channel soundbar and wireless subwoofer in a dark minimalist living room"
                  loading="lazy"
                  className="absolute inset-0 w-full h-full object-cover object-[72%_55%] opacity-80 md:opacity-95"
                />
                <div
                  className="absolute inset-0"
                  style={{
                    background:
                      "linear-gradient(90deg, rgba(16,16,16,0.92) 0%, rgba(16,16,16,0.68) 46%, rgba(16,16,16,0.12) 100%)",
                  }}
                />
                <div className="relative z-10 p-7 lg:p-14 max-w-[520px] space-y-4">
                  <p className="text-[12px] font-bold uppercase tracking-[0.12em] text-white/75">
                    {sec.eyebrow || "HOME CINEMA"}
                  </p>
                  <h2 className="text-[34px] lg:text-[48px] font-extrabold leading-[1.02] tracking-[-0.035em]">
                    {sec.title || "Cinema at home."}
                  </h2>
                  {sec.subtitle && (
                    <p className="text-[15px] text-white/85 leading-relaxed">
                      {sec.subtitle}
                    </p>
                  )}
                  <div className="pt-1">
                    <Link
                      href={sec.ctaHref || "/category/soundbars"}
                      className="h-12 px-6 bg-white hover:bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center gap-2 transition-colors"
                    >
                      {sec.ctaLabel || "Shop soundbars"}
                      <ArrowRight className="w-4 h-4" />
                    </Link>
                  </div>
                </div>
              </div>
            </section>
          );
        }

        // 6. SHOP BY VIBE / BUNDLES / REELS STRIP
        if (sec.key === "vibe_grid") {
          const vibes = [
            { title: "Campus Essentials", desc: "TWS, slim power banks & silent mice", href: "/collections/campus-essentials", img: "/images/cat-earbuds.jpg" },
            { title: "Gaming & Desk Setups", desc: "Soundbars, smart speakers & cables", href: "/collections/gaming-desk-setups", img: "/images/prod-smart-speaker.jpg" },
            { title: "Gym & Fitness Gear", desc: "Sweat-resistant neckbands & watches", href: "/collections/gym-fitness-gear", img: "/images/cat-watches.jpg" },
            { title: "Build Your Bundle", desc: "Pick 3+ essentials for 10% off automatically", href: "/bundles", img: "/images/cat-powerbank.jpg" },
          ];
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="flex flex-wrap items-end justify-between gap-3 mb-6">
                <div>
                  <p className="text-[11px] font-bold uppercase tracking-[0.1em] text-[#525252] mb-1">
                    {sec.eyebrow || "SHOP BY VIBE"}
                  </p>
                  <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                    {sec.title || "Gear for your actual day."}
                  </h2>
                </div>
                <Link
                  href="/reels"
                  className="inline-flex items-center gap-1.5 text-[14px] font-bold text-[#101010] hover:text-[#15499A] min-h-[44px]"
                >
                  <Play className="w-4 h-4" />
                  Shoppable reels
                </Link>
              </div>
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5">
                {vibes.map((v) => (
                  <Link
                    key={v.href}
                    href={v.href}
                    className="group flex flex-col border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] overflow-hidden transition-colors bg-white"
                  >
                    <div className="aspect-[4/3] bg-[#F4F4F4] overflow-hidden">
                      <img src={v.img} alt={v.title} loading="lazy" className="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-200" />
                    </div>
                    <div className="p-4">
                      <h3 className="text-[15px] font-extrabold text-[#101010] mb-0.5">{v.title}</h3>
                      <p className="text-[13px] text-[#525252]">{v.desc}</p>
                    </div>
                  </Link>
                ))}
              </div>
            </section>
          );
        }

        // 7. COMPACT BRAND DIRECTORY
        if (sec.key === "brands_directory" && brands.length > 0) {
          const primaryBrands = brands.filter((b) => b.destinationType !== "filtered_destination");
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="flex items-end justify-between mb-5">
                <div>
                  <p className="text-[11px] font-bold uppercase tracking-[0.1em] text-[#525252] mb-1">
                    {sec.eyebrow || "OFFICIAL DIRECTORY"}
                  </p>
                  <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                    {sec.title || "Shop by brand"}
                  </h2>
                </div>
                <Link
                  href="/brands"
                  className="inline-flex items-center gap-1 text-[14px] font-bold text-[#101010] hover:text-[#15499A] min-h-[44px]"
                >
                  All brands
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
              <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                {primaryBrands.map((b) => (
                  <Link
                    key={b.slug}
                    href={`/brands/${b.slug}`}
                    className="h-14 px-3 bg-[#F4F4F4] hover:bg-[#101010] hover:text-white rounded-[4px] flex items-center justify-center text-center text-[13px] font-extrabold tracking-[-0.01em] text-[#101010] transition-colors"
                  >
                    {b.name}
                  </Link>
                ))}
              </div>
            </section>
          );
        }

        // 8 & 9. COMPARE INVITATION + BUSINESS GIFTING (paired editorial row)
        if (sec.key === "compare_invite") {
          const biz = getSection("business_cta");
          return (
            <section key={sec.key} className="ym-container pt-14 lg:pt-20">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div className="bg-[#F4F4F4] rounded-[6px] p-7 lg:p-10 flex flex-col justify-between gap-6">
                  <div className="space-y-3">
                    <Scale className="w-6 h-6 text-[#101010]" strokeWidth={1.75} />
                    <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                      {sec.title || "Compare side by side."}
                    </h2>
                    <p className="text-[15px] text-[#525252] max-w-[420px]">
                      {sec.subtitle ||
                        "Line up 2–4 products in the same category and inspect real verified specs with a differences-only toggle."}
                    </p>
                  </div>
                  <div>
                    <Link
                      href="/compare"
                      className="h-11 px-5 bg-[#101010] hover:bg-[#262626] text-white text-[14px] font-bold rounded-[4px] inline-flex items-center gap-2"
                    >
                      Open compare
                      <ArrowRight className="w-4 h-4" />
                    </Link>
                  </div>
                </div>

                {biz && biz.visible && (
                  <div className="border border-[#e5e5e5] rounded-[6px] p-7 lg:p-10 flex flex-col justify-between gap-6 bg-white">
                    <div className="space-y-3">
                      <Building2 className="w-6 h-6 text-[#15499A]" strokeWidth={1.75} />
                      <h2 className="text-[24px] lg:text-[28px] font-extrabold tracking-[-0.03em] text-[#101010]">
                        {biz.title || "Tech for teams & events."}
                      </h2>
                      <p className="text-[15px] text-[#525252] max-w-[420px]">
                        {biz.subtitle ||
                          "Bulk orders and corporate gifting with custom branding notes, optional GSTIN invoicing, and pan-India dispatch."}
                      </p>
                    </div>
                    <div>
                      <Link
                        href="/business"
                        className="h-11 px-5 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center gap-2"
                      >
                        {biz.ctaLabel || "Request a business quote"}
                        <ArrowRight className="w-4 h-4" />
                      </Link>
                    </div>
                  </div>
                )}
              </div>
            </section>
          );
        }

        return null;
      })}
    </div>
  );
}
