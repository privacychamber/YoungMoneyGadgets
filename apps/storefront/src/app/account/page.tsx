import React from "react";
import Link from "next/link";
import { ArrowRight } from "lucide-react";

export default function AccountPage() {
  return (
    <div className="ym-container py-12 lg:py-16 max-w-[760px] space-y-6">
      <div className="border-b border-[#e5e5e5] pb-5">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">ACCOUNT</p>
        <h1 className="text-[32px] font-extrabold tracking-[-0.03em]">Your YoungMoney account</h1>
        <p className="text-[15px] text-[#525252] mt-1">
          Track guest orders, download GST invoices, manage wishlists, or submit cancellation/return requests without needing a password.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <Link href="/track" className="border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-6 space-y-2 transition-colors">
          <h2 className="text-[18px] font-extrabold">Track an order</h2>
          <p className="text-[14px] text-[#525252]">Check shipment status, download GST invoice, cancel or request a return.</p>
          <span className="inline-flex items-center gap-1 text-[13px] font-bold pt-2">Open tracking <ArrowRight className="w-4 h-4" /></span>
        </Link>
        <Link href="/wishlist" className="border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-6 space-y-2 transition-colors">
          <h2 className="text-[18px] font-extrabold">Saved wishlist</h2>
          <p className="text-[14px] text-[#525252]">View your saved gear and generate shareable collection links.</p>
          <span className="inline-flex items-center gap-1 text-[13px] font-bold pt-2">Open wishlist <ArrowRight className="w-4 h-4" /></span>
        </Link>
      </div>

      <div className="bg-[#F4F4F4] rounded-[6px] p-6 text-[13px] text-[#525252] space-y-2">
        <p className="font-bold text-[#101010]">Merchant Admin</p>
        <p>Authorized store staff can manage catalog, CMS sections, inventory, quotes, orders, and audit history at Medusa Admin (<code>http://localhost:9000/app/youngmoney</code>).</p>
      </div>
    </div>
  );
}
