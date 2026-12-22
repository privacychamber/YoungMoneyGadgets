import React from "react";
import Link from "next/link";
import { ArrowRight } from "lucide-react";
import { fetchBootstrap } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function BrandsDirectoryPage() {
  const boot = await fetchBootstrap();

  return (
    <div className="ym-container py-10 lg:py-14">
      <div className="border-b border-[#e5e5e5] pb-6 mb-10">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1.5">
          OFFICIAL BRAND INDEX
        </p>
        <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] text-[#101010]">
          Shop by brand
        </h1>
        <p className="text-[15px] text-[#525252] mt-2 max-w-[600px]">
          Every brand destination routes to the same canonical products, live inventory, and verified INR pricing as category browsing.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {boot.brands.map((b) => (
          <Link
            key={b.slug}
            href={`/brands/${b.slug}`}
            className="group border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-6 flex flex-col justify-between gap-4 transition-colors bg-white"
          >
            <div>
              <div className="flex items-center justify-between gap-2 mb-2">
                <h2 className="text-[20px] font-extrabold tracking-[-0.02em] text-[#101010] group-hover:text-[#15499A]">
                  {b.displayLabel}
                </h2>
                <span className="text-[10px] font-bold uppercase tracking-[0.08em] text-[#525252] bg-[#F4F4F4] px-2 py-0.5 rounded-[2px]">
                  {b.destinationType.replace(/_/g, " ")}
                </span>
              </div>
              <p className="text-[14px] text-[#525252] leading-relaxed">{b.description}</p>
            </div>
            <span className="inline-flex items-center gap-1 text-[13px] font-bold text-[#101010]">
              Explore {b.name}
              <ArrowRight className="w-4 h-4 transition-transform group-hover:translate-x-0.5" />
            </span>
          </Link>
        ))}
      </div>
    </div>
  );
}
