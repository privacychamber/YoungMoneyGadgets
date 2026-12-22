import React from "react";
import Link from "next/link";
import { Wordmark } from "./Wordmark";
import type { StoreSettingsDTO } from "@/lib/types";

export function Footer({ store }: { store: StoreSettingsDTO }) {
  return (
    <footer className="bg-[#101010] text-white mt-20">
      <div className="ym-container py-14">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/15">
          <div className="lg:col-span-4 space-y-4">
            <Wordmark dark size="lg" />
            <p className="text-[14px] text-white/75 max-w-[300px] leading-relaxed">
              {store.tagline || "Tech That Gets You."} Multi-brand audio, wearables, power, and desk gear curated for India.
            </p>
            <div className="text-[12px] text-white/60 space-y-1">
              <div>{store.supportEmail}</div>
              <div>{store.supportPhone}</div>
            </div>
            {store.demoMode && (
              <p className="inline-block text-[11px] font-semibold uppercase tracking-[0.08em] border border-white/25 text-white/80 px-2 py-1 rounded-[2px]">
                Development Demo Store · Fictional SKUs & Prices
              </p>
            )}
          </div>

          <div className="lg:col-span-2 space-y-3">
            <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-white/60">Shop</h3>
            <ul className="space-y-2 text-[14px]">
              <li><Link href="/shop" className="text-white/85 hover:text-[#C1FA00] transition-colors">All products</Link></li>
              <li><Link href="/drops" className="text-white/85 hover:text-[#C1FA00] transition-colors">Fresh drops</Link></li>
              <li><Link href="/under-2000" className="text-white/85 hover:text-[#C1FA00] transition-colors">Under ₹2,000</Link></li>
              <li><Link href="/collections/deals" className="text-white/85 hover:text-[#C1FA00] transition-colors">Deals</Link></li>
              <li><Link href="/bundles" className="text-white/85 hover:text-[#C1FA00] transition-colors">Build a bundle</Link></li>
              <li><Link href="/reels" className="text-white/85 hover:text-[#C1FA00] transition-colors">Shoppable reels</Link></li>
            </ul>
          </div>

          <div className="lg:col-span-2 space-y-3">
            <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-white/60">Discover</h3>
            <ul className="space-y-2 text-[14px]">
              <li><Link href="/brands" className="text-white/85 hover:text-[#C1FA00] transition-colors">Brand directory</Link></li>
              <li><Link href="/collections/campus-essentials" className="text-white/85 hover:text-[#C1FA00] transition-colors">Campus essentials</Link></li>
              <li><Link href="/collections/gaming-desk-setups" className="text-white/85 hover:text-[#C1FA00] transition-colors">Gaming & desk</Link></li>
              <li><Link href="/collections/gym-fitness-gear" className="text-white/85 hover:text-[#C1FA00] transition-colors">Gym & fitness</Link></li>
              <li><Link href="/compare" className="text-white/85 hover:text-[#C1FA00] transition-colors">Compare specs</Link></li>
              <li><Link href="/business" className="text-white/85 hover:text-[#C1FA00] transition-colors">Business & gifting</Link></li>
            </ul>
          </div>

          <div className="lg:col-span-2 space-y-3">
            <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-white/60">Help</h3>
            <ul className="space-y-2 text-[14px]">
              <li><Link href="/track" className="text-white/85 hover:text-[#C1FA00] transition-colors">Track order</Link></li>
              <li><Link href="/account" className="text-white/85 hover:text-[#C1FA00] transition-colors">Account & returns</Link></li>
              <li><Link href="/support" className="text-white/85 hover:text-[#C1FA00] transition-colors">Support</Link></li>
              <li><Link href="/about" className="text-white/85 hover:text-[#C1FA00] transition-colors">About</Link></li>
              <li><Link href="/contact" className="text-white/85 hover:text-[#C1FA00] transition-colors">Contact</Link></li>
            </ul>
          </div>

          <div className="lg:col-span-2 space-y-3">
            <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-white/60">Policies</h3>
            <ul className="space-y-2 text-[14px]">
              <li><Link href="/policies/privacy" className="text-white/85 hover:text-[#C1FA00] transition-colors">Privacy policy</Link></li>
              <li><Link href="/policies/terms" className="text-white/85 hover:text-[#C1FA00] transition-colors">Terms of sale</Link></li>
              <li><Link href="/policies/returns" className="text-white/85 hover:text-[#C1FA00] transition-colors">Returns & warranty</Link></li>
              <li><Link href="/policies/shipping" className="text-white/85 hover:text-[#C1FA00] transition-colors">Shipping & COD</Link></li>
            </ul>
          </div>
        </div>

        <div className="pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-[12px] text-white/60">
          <span>© {new Date().getUTCFullYear()} {store.storeName || "YoungMoney Gadgets"}. All times displayed in IST (Asia/Kolkata).</span>
          <span>INR (₹) · en-IN</span>
        </div>
      </div>
    </footer>
  );
}
