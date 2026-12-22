import React from "react";
import Link from "next/link";

export default function SupportPage() {
  return (
    <div className="ym-container py-12 lg:py-16 max-w-[740px] space-y-5">
      <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">SUPPORT</p>
      <h1 className="text-[36px] font-extrabold tracking-[-0.035em]">Orders, returns & warranty</h1>
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
        <Link href="/track" className="bg-[#F4F4F4] rounded-[6px] p-5 hover:bg-[#ebebeb]">
          <h2 className="font-extrabold mb-1">Track or cancel order</h2>
          <p className="text-[#525252]">Look up live status, print GST invoice, or request a return.</p>
        </Link>
        <Link href="/policies/returns" className="bg-[#F4F4F4] rounded-[6px] p-5 hover:bg-[#ebebeb]">
          <h2 className="font-extrabold mb-1">Returns & warranty terms</h2>
          <p className="text-[#525252]">Review eligibility for replacement and manufacturer warranty claims.</p>
        </Link>
      </div>
    </div>
  );
}
