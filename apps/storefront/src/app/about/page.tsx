import React from "react";
import Link from "next/link";
import { fetchBootstrap } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function AboutPage() {
  const boot = await fetchBootstrap().catch(() => null);
  return (
    <div className="ym-container py-12 lg:py-16 max-w-[740px] space-y-5">
      <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">ABOUT</p>
      <h1 className="text-[36px] font-extrabold tracking-[-0.035em]">
        {boot?.store.storeName || "YoungMoney Gadgets"}
      </h1>
      <p className="text-[16px] text-[#525252] leading-relaxed">
        Tech That Gets You. We curate audio, wearables, power, smart home, and car tech across 16 reference labels with honest specifications, Indian GST invoicing, and zero fake urgency.
      </p>
      <p className="text-[14px] text-[#525252]">
        Need help? Visit <Link href="/support" className="text-[#15499A] font-bold underline">Support</Link>, <Link href="/track" className="text-[#15499A] font-bold underline">Track an Order</Link>, or <Link href="/business" className="text-[#15499A] font-bold underline">Business & Gifting</Link>.
      </p>
    </div>
  );
}
