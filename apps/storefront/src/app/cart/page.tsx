"use client";

import React from "react";
import Link from "next/link";
import { Minus, Plus, Trash2, ArrowRight } from "lucide-react";
import { useStore } from "@/lib/store-context";
import { formatInr } from "@/lib/format";

export default function CartPage() {
  const { cart, cartSubtotalPaise, updateCartQty, removeFromCart } = useStore();

  return (
    <div className="ym-container py-10 lg:py-14">
      <h1 className="text-[32px] lg:text-[42px] font-extrabold tracking-[-0.035em] border-b border-[#e5e5e5] pb-5 mb-8">
        Your bag
      </h1>
      {cart.length === 0 ? (
        <div className="bg-[#F4F4F4] rounded-[6px] p-10 text-center space-y-4">
          <p className="text-[18px] font-bold">Your bag is empty</p>
          <Link href="/drops" className="h-12 px-6 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center">
            Shop Fresh Drops
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10">
          <ul className="lg:col-span-8 divide-y divide-[#e5e5e5]">
            {cart.map((item) => (
              <li key={item.variantId} className="py-5 flex gap-4">
                <img src={item.image} alt={item.productTitle} className="w-24 h-24 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0" />
                <div className="flex-1 min-w-0">
                  <div className="flex justify-between gap-3">
                    <Link href={`/product/${item.productSlug}`} className="text-[16px] font-extrabold text-[#101010] hover:text-[#15499A]">
                      {item.productTitle}
                    </Link>
                    <button type="button" onClick={() => removeFromCart(item.variantId)} aria-label="Remove item" className="w-10 h-10 flex items-center justify-center text-[#525252] hover:text-[#b91c1c] cursor-pointer">
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </div>
                  <p className="text-[13px] text-[#525252] mb-3">{item.variantTitle} · SKU {item.sku}</p>
                  <div className="flex items-center justify-between">
                    <div className="inline-flex items-center border border-[#d0d0d0] rounded-[4px]">
                      <button type="button" onClick={() => updateCartQty(item.variantId, item.quantity - 1)} className="w-10 h-10 flex items-center justify-center cursor-pointer"><Minus className="w-4 h-4" /></button>
                      <span className="w-9 text-center font-bold tabular-nums">{item.quantity}</span>
                      <button type="button" onClick={() => updateCartQty(item.variantId, item.quantity + 1)} disabled={item.quantity >= item.availableQty} className="w-10 h-10 flex items-center justify-center disabled:opacity-40 cursor-pointer"><Plus className="w-4 h-4" /></button>
                    </div>
                    <span className="text-[17px] font-extrabold tabular-nums">{formatInr(item.unitPricePaise * item.quantity)}</span>
                  </div>
                </div>
              </li>
            ))}
          </ul>
          <aside className="lg:col-span-4 bg-[#F4F4F4] rounded-[6px] p-6 h-fit space-y-4">
            <h2 className="text-[18px] font-extrabold">Order summary</h2>
            <div className="flex justify-between text-[15px]">
              <span className="text-[#525252]">Subtotal (incl. GST)</span>
              <span className="font-extrabold tabular-nums">{formatInr(cartSubtotalPaise)}</span>
            </div>
            <p className="text-[12px] text-[#525252]">Shipping, coupons, COD eligibility, and GST breakdown are calculated live at checkout.</p>
            <Link href="/checkout" className="w-full h-12 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center justify-center gap-2">
              Proceed to checkout <ArrowRight className="w-4 h-4" />
            </Link>
          </aside>
        </div>
      )}
    </div>
  );
}
