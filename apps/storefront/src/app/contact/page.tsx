import React from "react";
import { fetchBootstrap } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function ContactPage() {
  const boot = await fetchBootstrap().catch(() => null);
  return (
    <div className="ym-container py-12 lg:py-16 max-w-[740px] space-y-4">
      <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">CONTACT</p>
      <h1 className="text-[36px] font-extrabold tracking-[-0.035em]">Talk to YoungMoney</h1>
      <div className="bg-[#F4F4F4] rounded-[6px] p-6 space-y-2 text-[15px]">
        <p><strong>Email:</strong> {boot?.store.supportEmail || "support@youngmoneygadgets.in"}</p>
        <p><strong>Phone:</strong> {boot?.store.supportPhone || "+91 22 4000 0000 (Demo)"}</p>
        <p><strong>Entity:</strong> {boot?.store.legalName || "YoungMoney Gadgets (Demo)"}</p>
        <p className="text-[13px] text-[#525252]">All business hours and timestamps display in IST (Asia/Kolkata).</p>
      </div>
    </div>
  );
}
