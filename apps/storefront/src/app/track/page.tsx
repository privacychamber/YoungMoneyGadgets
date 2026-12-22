"use client";

import React, { useEffect, useState } from "react";
import { Printer, AlertCircle } from "lucide-react";
import { formatInr, formatIstDate } from "@/lib/format";

interface TrackedOrder {
  orderNumber: string;
  createdAt: string;
  paymentMethod: string;
  paymentStatus: string;
  shipmentStatus: string;
  returnStatus: string;
  trackingNumber?: string | null;
  carrier?: string | null;
  businessName?: string | null;
  gstin?: string | null;
  refundedPaise: number;
  items: { productTitle: string; variantTitle: string; sku: string; hsnCode: string; quantity: number; unitPricePaise: number }[];
  totals: { subtotalPaise: number; discountPaise: number; shippingPaise: number; codFeePaise: number; cgstPaise: number; sgstPaise: number; igstPaise: number; totalTaxPaise: number; grandTotalPaise: number; taxMode: string };
  shippingAddress: { fullName: string; line1: string; city: string; state: string; pincode: string };
  timeline: { at: string; status: string; note: string }[];
  canCancel: boolean;
  canReturn: boolean;
}

export default function TrackOrderPage() {
  const [orderNumber, setOrderNumber] = useState("");
  const [contact, setContact] = useState("");
  const [order, setOrder] = useState<TrackedOrder | null>(null);
  const [error, setError] = useState("");
  const [actionMsg, setActionMsg] = useState("");
  const [reason, setReason] = useState("Changed mind");

  useEffect(() => {
    const sp = new URLSearchParams(window.location.search);
    const num = sp.get("orderNumber");
    if (num) setOrderNumber(num);
  }, []);

  const lookup = async (e: React.FormEvent) => {
    e.preventDefault();
    setError("");
    setActionMsg("");
    setOrder(null);
    const res = await fetch(
      `/api/ym/orders/track?orderNumber=${encodeURIComponent(orderNumber.trim())}&contact=${encodeURIComponent(contact.trim())}`
    );
    const data = await res.json();
    if (!res.ok) {
      setError(data.message || "Could not locate order.");
      return;
    }
    setOrder(data.order);
  };

  const manage = async (action: "cancel" | "return") => {
    if (!order) return;
    const res = await fetch("/api/ym/orders/manage", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action, orderNumber: order.orderNumber, contact, reason }),
    });
    const data = await res.json();
    if (!res.ok) {
      setError(data.message || "Action failed.");
      return;
    }
    setActionMsg(action === "cancel" ? "Order cancelled and stock released." : `Return requested (${data.returnNumber}).`);
  };

  return (
    <div className="ym-container py-10 lg:py-14 max-w-[820px]">
      <div className="no-print border-b border-[#e5e5e5] pb-6 mb-8">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">SECURE GUEST TRACKING</p>
        <h1 className="text-[32px] font-extrabold tracking-[-0.035em]">Track order & invoice</h1>
        <p className="text-[14px] text-[#525252] mt-1">Verify with your order number and matching email or phone.</p>
      </div>

      <form onSubmit={lookup} className="no-print grid grid-cols-1 sm:grid-cols-3 gap-3 mb-8">
        <input required value={orderNumber} onChange={(e) => setOrderNumber(e.target.value.toUpperCase())} placeholder="YM-2026-XXXXXX" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] uppercase" />
        <input required value={contact} onChange={(e) => setContact(e.target.value)} placeholder="Email or phone used at checkout" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
        <button type="submit" className="h-11 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
          Find order
        </button>
      </form>

      {error && (
        <div className="mb-6 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] p-4 rounded-[4px] text-[14px] font-semibold flex items-center gap-2">
          <AlertCircle className="w-4 h-4" /> {error}
        </div>
      )}
      {actionMsg && (
        <div className="mb-6 bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] p-4 rounded-[4px] text-[14px] font-semibold">
          {actionMsg}
        </div>
      )}

      {order && (
        <div className="border border-[#e5e5e5] rounded-[6px] p-6 lg:p-8 space-y-6 bg-white">
          <div className="flex flex-wrap items-start justify-between gap-4 border-b border-[#e5e5e5] pb-5">
            <div>
              <h2 className="text-[22px] font-extrabold">{order.orderNumber}</h2>
              <p className="text-[13px] text-[#525252]">Placed {formatIstDate(order.createdAt, true)} IST</p>
              {order.businessName && <p className="text-[12px] text-[#101010] font-semibold mt-1">{order.businessName} · GSTIN: {order.gstin}</p>}
            </div>
            <div className="text-right space-y-1 text-[12px]">
              <div>Payment: <strong className="uppercase">{order.paymentStatus}</strong></div>
              <div>Shipment: <strong className="uppercase">{order.shipmentStatus}</strong></div>
              <div>Return: <strong className="uppercase">{order.returnStatus}</strong></div>
              {order.trackingNumber && <div>AWB: <strong>{order.trackingNumber}</strong> ({order.carrier})</div>}
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-[13px] border-collapse">
              <thead>
                <tr className="border-b border-[#e5e5e5] text-left text-[#525252]">
                  <th className="py-2">Item</th>
                  <th className="py-2">HSN</th>
                  <th className="py-2 text-right">Qty</th>
                  <th className="py-2 text-right">Amount</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#f0f0f0]">
                {order.items.map((item) => (
                  <tr key={item.sku}>
                    <td className="py-2.5 font-semibold">{item.productTitle} ({item.variantTitle})</td>
                    <td className="py-2.5 text-[#525252]">{item.hsnCode}</td>
                    <td className="py-2.5 text-right tabular-nums">{item.quantity}</td>
                    <td className="py-2.5 text-right font-bold tabular-nums">{formatInr(item.unitPricePaise * item.quantity)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className="bg-[#F4F4F4] p-4 rounded-[4px] text-[13px] space-y-1">
            <div className="flex justify-between"><span>Subtotal</span><span className="tabular-nums">{formatInr(order.totals.subtotalPaise)}</span></div>
            <div className="flex justify-between"><span>GST ({order.totals.taxMode === "intra_state" ? "CGST+SGST" : "IGST"})</span><span className="tabular-nums">{formatInr(order.totals.totalTaxPaise)}</span></div>
            <div className="flex justify-between"><span>Shipping</span><span className="tabular-nums">{formatInr(order.totals.shippingPaise)}</span></div>
            {order.refundedPaise > 0 && <div className="flex justify-between text-[#b91c1c] font-semibold"><span>Refunded</span><span className="tabular-nums">−{formatInr(order.refundedPaise)}</span></div>}
            <div className="flex justify-between text-[16px] font-extrabold border-t border-[#d0d0d0] pt-2"><span>Total</span><span className="tabular-nums">{formatInr(order.totals.grandTotalPaise)}</span></div>
          </div>

          <div className="no-print flex flex-wrap items-center justify-between gap-3 pt-2">
            <button type="button" onClick={() => window.print()} className="h-10 px-4 border border-[#101010] rounded-[4px] text-[13px] font-bold inline-flex items-center gap-1.5 cursor-pointer">
              <Printer className="w-4 h-4" /> Print / Download GST Invoice
            </button>

            {(order.canCancel || order.canReturn) && (
              <div className="flex items-center gap-2">
                <input value={reason} onChange={(e) => setReason(e.target.value)} placeholder="Reason" className="h-10 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]" />
                {order.canCancel && (
                  <button type="button" onClick={() => void manage("cancel")} className="h-10 px-4 bg-[#101010] text-white rounded-[4px] text-[13px] font-bold cursor-pointer">Cancel order</button>
                )}
                {order.canReturn && (
                  <button type="button" onClick={() => void manage("return")} className="h-10 px-4 bg-[#101010] text-white rounded-[4px] text-[13px] font-bold cursor-pointer">Request return</button>
                )}
              </div>
            )}
          </div>

          <div className="border-t border-[#e5e5e5] pt-4 space-y-2">
            <h3 className="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252]">Timeline (IST)</h3>
            <ul className="space-y-1.5 text-[13px]">
              {order.timeline.map((t, i) => (
                <li key={i} className="flex justify-between gap-4">
                  <span><strong>{t.status}</strong> — {t.note}</span>
                  <span className="text-[#666666] shrink-0 text-[11px]">{formatIstDate(t.at, true)}</span>
                </li>
              ))}
            </ul>
          </div>
        </div>
      )}
    </div>
  );
}
