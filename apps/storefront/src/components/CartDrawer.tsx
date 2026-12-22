"use client";

import React from "react";
import Link from "next/link";
import { X, Minus, Plus, Trash2, ArrowRight, RotateCcw } from "lucide-react";
import { useStore } from "@/lib/store-context";
import { formatInr } from "@/lib/format";

export function CartDrawer() {
  const {
    cart,
    cartCount,
    cartSubtotalPaise,
    cartOpen,
    setCartOpen,
    updateCartQty,
    removeFromCart,
    undoToast,
    undoRemove,
    dismissUndo,
  } = useStore();

  return (
    <>
      {cartOpen && (
        <div
          className="fixed inset-0 z-50 flex justify-end"
          role="dialog"
          aria-modal="true"
          aria-label="Shopping bag"
        >
          <div className="fixed inset-0 bg-black/40" onClick={() => setCartOpen(false)} />
          <aside className="relative z-10 w-full max-w-[440px] bg-white h-full flex flex-col border-l border-[#e5e5e5]">
            <div className="flex items-center justify-between px-5 py-4 border-b border-[#e5e5e5]">
              <div>
                <h2 className="text-[18px] font-bold tracking-[-0.02em] text-[#101010]">
                  Your bag ({cartCount})
                </h2>
                <p className="text-[12px] text-[#525252]">
                  {cartSubtotalPaise >= 99900
                    ? "Free standard shipping unlocked"
                    : `Add ${formatInr(99900 - cartSubtotalPaise)} more for free shipping`}
                </p>
              </div>
              <button
                type="button"
                aria-label="Close bag"
                onClick={() => setCartOpen(false)}
                className="w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="flex-1 overflow-y-auto px-5 py-4">
              {cart.length === 0 ? (
                <div className="h-full flex flex-col items-center justify-center text-center py-12">
                  <p className="text-[16px] font-bold text-[#101010] mb-1">Your bag is empty</p>
                  <p className="text-[14px] text-[#525252] mb-6 max-w-[260px]">
                    Start with Fresh Drops or explore verified in-stock gear under ₹2,000.
                  </p>
                  <div className="flex flex-col sm:flex-row gap-2">
                    <Link
                      href="/drops"
                      onClick={() => setCartOpen(false)}
                      className="h-11 px-5 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center justify-center"
                    >
                      Fresh Drops
                    </Link>
                    <Link
                      href="/under-2000"
                      onClick={() => setCartOpen(false)}
                      className="h-11 px-5 border border-[#101010] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center justify-center"
                    >
                      Under ₹2K
                    </Link>
                  </div>
                </div>
              ) : (
                <ul className="divide-y divide-[#e5e5e5]">
                  {cart.map((item) => (
                    <li key={item.variantId} className="py-4 flex gap-3.5">
                      <Link
                        href={`/product/${item.productSlug}`}
                        onClick={() => setCartOpen(false)}
                        className="w-20 h-20 bg-[#F4F4F4] rounded-[4px] overflow-hidden shrink-0"
                      >
                        <img
                          src={item.image}
                          alt={item.productTitle}
                          className="w-full h-full object-cover"
                        />
                      </Link>
                      <div className="flex-1 min-w-0">
                        <div className="flex items-start justify-between gap-2">
                          <Link
                            href={`/product/${item.productSlug}`}
                            onClick={() => setCartOpen(false)}
                            className="text-[14px] font-bold text-[#101010] leading-snug line-clamp-2 hover:text-[#15499A]"
                          >
                            {item.productTitle}
                          </Link>
                          <button
                            type="button"
                            onClick={() => removeFromCart(item.variantId)}
                            aria-label={`Remove ${item.productTitle}`}
                            className="w-9 h-9 -mt-1 -mr-1 flex items-center justify-center text-[#525252] hover:text-[#b91c1c] rounded-[4px] cursor-pointer shrink-0"
                          >
                            <Trash2 className="w-4 h-4" strokeWidth={1.75} />
                          </button>
                        </div>
                        <p className="text-[12px] text-[#525252] mb-2">
                          {item.variantTitle} · {item.sku}
                        </p>
                        <div className="flex items-center justify-between">
                          <div className="inline-flex items-center border border-[#d0d0d0] rounded-[4px]">
                            <button
                              type="button"
                              aria-label="Decrease quantity"
                              onClick={() => updateCartQty(item.variantId, item.quantity - 1)}
                              className="w-9 h-9 flex items-center justify-center hover:bg-[#F4F4F4] cursor-pointer"
                            >
                              <Minus className="w-3.5 h-3.5" />
                            </button>
                            <span className="w-8 text-center text-[13px] font-bold tabular-nums">
                              {item.quantity}
                            </span>
                            <button
                              type="button"
                              aria-label="Increase quantity"
                              onClick={() => updateCartQty(item.variantId, item.quantity + 1)}
                              disabled={item.quantity >= item.availableQty}
                              className="w-9 h-9 flex items-center justify-center hover:bg-[#F4F4F4] disabled:opacity-40 cursor-pointer"
                            >
                              <Plus className="w-3.5 h-3.5" />
                            </button>
                          </div>
                          <span className="text-[15px] font-bold text-[#101010] tabular-nums">
                            {formatInr(item.unitPricePaise * item.quantity)}
                          </span>
                        </div>
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </div>

            {cart.length > 0 && (
              <div className="border-t border-[#e5e5e5] p-5 space-y-3 bg-white">
                <div className="flex items-center justify-between text-[14px] text-[#525252]">
                  <span>Subtotal (incl. GST)</span>
                  <span className="text-[18px] font-bold text-[#101010] tabular-nums">
                    {formatInr(cartSubtotalPaise)}
                  </span>
                </div>
                <p className="text-[12px] text-[#666666]">
                  Final shipping, coupons, COD rules, and GST split are calculated authoritatively on the server at checkout.
                </p>
                <div className="grid grid-cols-1 gap-2">
                  <Link
                    href="/checkout"
                    onClick={() => setCartOpen(false)}
                    className="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center justify-center gap-2 transition-colors"
                  >
                    Checkout
                    <ArrowRight className="w-4 h-4" />
                  </Link>
                  <Link
                    href="/cart"
                    onClick={() => setCartOpen(false)}
                    className="h-11 w-full border border-[#d0d0d0] hover:border-[#101010] text-[#101010] text-[14px] font-semibold rounded-[4px] inline-flex items-center justify-center transition-colors"
                  >
                    View full bag
                  </Link>
                </div>
              </div>
            )}
          </aside>
        </div>
      )}

      {/* Undo remove toast */}
      {undoToast && (
        <div
          role="status"
          aria-live="polite"
          className="fixed bottom-4 left-4 right-4 sm:left-auto sm:right-6 sm:w-[360px] z-[60] bg-[#101010] text-white px-4 py-3 rounded-[6px] flex items-center justify-between gap-3 border border-white/10"
        >
          <span className="text-[13px] font-medium truncate">{undoToast.message}</span>
          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={undoRemove}
              className="inline-flex items-center gap-1 text-[13px] font-bold text-[#C1FA00] hover:underline cursor-pointer min-h-[36px] px-1"
            >
              <RotateCcw className="w-3.5 h-3.5" />
              Undo
            </button>
            <button
              type="button"
              onClick={dismissUndo}
              aria-label="Dismiss notification"
              className="w-8 h-8 flex items-center justify-center text-white/70 hover:text-white cursor-pointer"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>
      )}
    </>
  );
}
