import React from "react";
import Link from "next/link";
import { ArrowRight, Film } from "lucide-react";
import { fetchProducts } from "@/lib/api";
import { formatInr } from "@/lib/format";

export const dynamic = "force-dynamic";

export default async function ShoppableReelsPage() {
  const { products } = await fetchProducts({ limit: 12 });
  const reels = [
    {
      title: "Morning metro audio setup",
      caption: "35 hrs playback earbuds paired with a slim 20000mAh power bank.",
      image: "/images/hero-audio-edit.jpg",
      product: products.find((p) => p.slug === "boat-airdopes-alpha-tws-demo") ?? products[0],
    },
    {
      title: "Living room cinema upgrade",
      caption: "2.1 soundbar with dedicated cube subwoofer under ₹10K.",
      image: "/images/editorial-soundbar.jpg",
      product: products.find((p) => p.slug === "mivi-fort-s240-soundbar-demo") ?? products[1],
    },
    {
      title: "Everyday carry under ₹2,000",
      caption: "Braided 100W cable, compact TWS, and slim alloy power.",
      image: "/images/banner-under2k.jpg",
      product: products.find((p) => p.slug === "toreto-powercore-20k-demo") ?? products[2],
    },
    {
      title: "Road-ready 2.7K dash cam",
      caption: "Clear wide-angle plate capture built for Indian commutes.",
      image: "/images/cat-dashcam.jpg",
      product: products.find((p) => p.slug === "qubo-dashcam-pro-2k-demo") ?? products[3],
    },
  ].filter((r) => Boolean(r.product));

  return (
    <div className="ym-container py-10 lg:py-14">
      <div className="border-b border-[#e5e5e5] pb-6 mb-8">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5 flex items-center gap-1.5">
          <Film className="w-3.5 h-3.5" /> SHOPPABLE REELS
        </p>
        <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010]">
          Editorial setups. Direct to SKU.
        </h1>
        <p className="text-[15px] text-[#525252] mt-2 max-w-[600px]">
          Every story card links directly to verified canonical products and live INR pricing. Static editorial frames are used here until short-form video CDN assets are supplied.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        {reels.map((reel) => (
          <article key={reel.title} className="group border border-[#e5e5e5] rounded-[6px] overflow-hidden flex flex-col bg-white">
            <div className="relative aspect-[9/14] bg-[#101010] overflow-hidden">
              <img
                src={reel.image}
                alt={reel.title}
                className="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-200 opacity-90"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent flex flex-col justify-end p-5 text-white">
                <h2 className="text-[18px] font-extrabold leading-tight mb-1">{reel.title}</h2>
                <p className="text-[13px] text-white/80 mb-3">{reel.caption}</p>
                {reel.product && (
                  <Link
                    href={`/product/${reel.product.slug}`}
                    className="bg-white text-[#101010] p-2.5 rounded-[4px] flex items-center gap-2.5 hover:bg-[#C1FA00] transition-colors"
                  >
                    <img
                      src={reel.product.media[0]?.url}
                      alt={reel.product.title}
                      className="w-11 h-11 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0"
                    />
                    <div className="min-w-0 flex-1">
                      <div className="text-[12px] font-bold truncate">{reel.product.title}</div>
                      <div className="text-[12px] font-extrabold tabular-nums">
                        {formatInr(reel.product.minPricePaise)}
                      </div>
                    </div>
                    <ArrowRight className="w-4 h-4 shrink-0" />
                  </Link>
                )}
              </div>
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
