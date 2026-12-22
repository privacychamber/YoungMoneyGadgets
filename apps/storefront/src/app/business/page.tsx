"use client";

import React, { useState } from "react";
import { Building2, CheckCircle2 } from "lucide-react";

export default function BusinessPage() {
  const [form, setForm] = useState({
    companyName: "",
    contactName: "",
    email: "",
    phone: "",
    gstin: "",
    productInterest: "boAt Airdopes / Noise Smartwatches (Corporate Gift Kit)",
    quantity: "50",
    targetBudgetRupees: "",
    deliveryPincode: "400013",
    neededBy: "",
    brandingNotes: "",
  });
  const [msg, setMsg] = useState("");
  const [quoteNumber, setQuoteNumber] = useState("");
  const [error, setError] = useState("");

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError("");
    const res = await fetch("/api/ym/business-quotes", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        ...form,
        quantity: Number(form.quantity),
        targetBudgetRupees: form.targetBudgetRupees ? Number(form.targetBudgetRupees) : undefined,
      }),
    });
    const data = await res.json();
    if (!res.ok) {
      setError(data.message || "Could not submit enquiry.");
      return;
    }
    setQuoteNumber(data.quoteNumber);
    setMsg(data.message);
  };

  return (
    <div className="ym-container py-10 lg:py-14 max-w-[780px]">
      <div className="border-b border-[#e5e5e5] pb-6 mb-8 space-y-2">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#15499A] flex items-center gap-1.5">
          <Building2 className="w-4 h-4" /> BUSINESS & CORPORATE GIFTING
        </p>
        <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em]">
          Bulk tech for teams & events.
        </h1>
        <p className="text-[15px] text-[#525252]">
          Enquiries go directly to merchant admin for quote review and draft-order conversion. Negotiated pricing is kept strictly private.
        </p>
      </div>

      {quoteNumber ? (
        <div className="bg-[#F4F4F4] rounded-[6px] p-8 space-y-3">
          <CheckCircle2 className="w-8 h-8 text-[#166534]" />
          <h2 className="text-[22px] font-extrabold">Enquiry received: {quoteNumber}</h2>
          <p className="text-[14px] text-[#525252]">{msg}</p>
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-4">
          {error && <p className="text-[13px] font-semibold text-[#b91c1c] bg-[#fef2f2] p-3 rounded-[4px]">{error}</p>}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input required value={form.companyName} onChange={(e) => setForm({ ...form, companyName: e.target.value })} placeholder="Company / Organization name" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input required value={form.contactName} onChange={(e) => setForm({ ...form, contactName: e.target.value })} placeholder="Contact person" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input required type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="Work email" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input required value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} placeholder="Phone number" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input value={form.gstin} onChange={(e) => setForm({ ...form, gstin: e.target.value.toUpperCase() })} placeholder="GSTIN (optional)" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] uppercase" />
            <input required value={form.deliveryPincode} onChange={(e) => setForm({ ...form, deliveryPincode: e.target.value.replace(/\D/g, "").slice(0, 6) })} placeholder="Delivery PIN code" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums" />
          </div>
          <input required value={form.productInterest} onChange={(e) => setForm({ ...form, productInterest: e.target.value })} placeholder="Products or categories of interest" className="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input required type="number" min={5} value={form.quantity} onChange={(e) => setForm({ ...form, quantity: e.target.value })} placeholder="Quantity (min 5)" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input type="number" value={form.targetBudgetRupees} onChange={(e) => setForm({ ...form, targetBudgetRupees: e.target.value })} placeholder="Target budget / unit (₹)" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input type="date" value={form.neededBy} onChange={(e) => setForm({ ...form, neededBy: e.target.value })} className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          </div>
          <textarea rows={3} value={form.brandingNotes} onChange={(e) => setForm({ ...form, brandingNotes: e.target.value })} placeholder="Branding, sleeve packaging, or multi-city split delivery notes" className="w-full p-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
          <button type="submit" className="h-12 px-8 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
            Submit bulk enquiry
          </button>
        </form>
      )}
    </div>
  );
}
