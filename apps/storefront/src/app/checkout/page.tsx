"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { ShieldCheck, Lock, ArrowRight, CheckCircle2, AlertCircle } from "lucide-react";
import { useStore } from "@/lib/store-context";
import { formatInr, isValidGstin, isValidIndianPincode } from "@/lib/format";
import type { ServiceabilityResult, TotalsBreakdown } from "@/lib/types";

interface QuoteResponse {
  serviceability: ServiceabilityResult;
  totals: TotalsBreakdown & { couponValid?: boolean; codAllowed?: boolean; codBlockReason?: string | null };
  stockErrors: string[];
}

export default function CheckoutPage() {
  const { cart, clearCart, couponCode, setCouponCode, trackEvent } = useStore();

  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [fullName, setFullName] = useState("");
  const [line1, setLine1] = useState("");
  const [line2, setLine2] = useState("");
  const [city, setCity] = useState("Mumbai");
  const [stateName, setStateName] = useState("Maharashtra");
  const [pincode, setPincode] = useState("400013");
  const [businessInvoice, setBusinessInvoice] = useState(false);
  const [businessName, setBusinessName] = useState("");
  const [gstin, setGstin] = useState("");
  const [consentMarketing, setConsentMarketing] = useState(false);
  const [shippingMethod, setShippingMethod] = useState<"standard" | "express">("standard");
  const [paymentMethod, setPaymentMethod] = useState<"razorpay" | "cod">("razorpay");
  const [couponDraft, setCouponDraft] = useState(couponCode || "");
  const [isBundle, setIsBundle] = useState(false);

  const [quote, setQuote] = useState<QuoteResponse | null>(null);
  const [quoteLoading, setQuoteLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState("");
  const [submitting, setSubmitting] = useState(false);

  const [pendingOrder, setPendingOrder] = useState<{
    orderNumber: string;
    paymentMethod: string;
    totals: TotalsBreakdown;
    razorpayOrder?: { razorpayOrderId: string; amountPaise: number; mode: string } | null;
    purchaseEventId: string;
  } | null>(null);
  const [confirmedOrder, setConfirmedOrder] = useState<{
    orderNumber: string;
    paymentMethod: string;
    paymentStatus: string;
    totals: TotalsBreakdown;
    etaLabel?: string;
    purchaseEventId: string;
  } | null>(null);

  useEffect(() => {
    try {
      if (window.location.search.includes("bundle=1") || sessionStorage.getItem("ym_bundle_checkout") === "1") {
        setIsBundle(true);
      }
    } catch {}
    trackEvent({ event: "begin_checkout", params: { item_count: cart.reduce((s, i) => s + i.quantity, 0) } });
  }, [cart, trackEvent]);

  // Live server-authoritative quote refresh
  const refreshQuote = React.useCallback(async (overrideCoupon?: string) => {
    if (cart.length === 0) return;
    setQuoteLoading(true);
    try {
      const res = await fetch("/api/ym/quote", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          items: cart.map((i) => ({ variantId: i.variantId, sku: i.sku, quantity: i.quantity })),
          pincode: isValidIndianPincode(pincode) ? pincode : "400013",
          couponCode: overrideCoupon ?? couponCode,
          paymentMethod,
          shippingMethod,
          isBundleCheckout: isBundle,
        }),
      });
      if (res.ok) {
        const data = (await res.json()) as QuoteResponse;
        setQuote(data);
        if (data.serviceability.city && !city) setCity(data.serviceability.city);
        if (data.serviceability.state && !stateName) setStateName(data.serviceability.state);
      }
    } catch {
      // keep previous quote
    } finally {
      setQuoteLoading(false);
    }
  }, [cart, pincode, couponCode, paymentMethod, shippingMethod, isBundle, city, stateName]);

  useEffect(() => {
    const t = setTimeout(() => void refreshQuote(), 200);
    return () => clearTimeout(t);
  }, [refreshQuote]);

  const applyCoupon = (e: React.FormEvent) => {
    e.preventDefault();
    setCouponCode(couponDraft.trim().toUpperCase());
    void refreshQuote(couponDraft.trim().toUpperCase());
  };

  const handleCheckoutSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg("");
    if (!isValidIndianPincode(pincode)) {
      setErrorMsg("Enter a valid 6-digit Indian PIN code.");
      return;
    }
    if (businessInvoice && gstin && !isValidGstin(gstin)) {
      setErrorMsg("Enter a valid 15-character GSTIN.");
      return;
    }
    if (quote?.serviceability && !quote.serviceability.serviceable) {
      setErrorMsg(quote.serviceability.reason || "This PIN code is unserviceable.");
      return;
    }

    setSubmitting(true);
    try {
      const idemKey = `chk_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
      const res = await fetch("/api/ym/checkout", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          idempotencyKey: idemKey,
          items: cart.map((i) => ({ variantId: i.variantId, sku: i.sku, quantity: i.quantity })),
          email,
          phone,
          shippingAddress: { fullName, line1, line2, city, state: stateName, pincode },
          businessName: businessInvoice ? businessName : "",
          gstin: businessInvoice ? gstin : "",
          couponCode,
          paymentMethod,
          shippingMethod,
          isBundleCheckout: isBundle,
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        setErrorMsg(data.message || "Checkout failed. Please check your details.");
        return;
      }

      if (consentMarketing) {
        void fetch("/api/ym/engagement", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            type: "abandoned",
            sessionKey: idemKey,
            email,
            phone,
            consentMarketing: true,
            subtotalPaise: data.totals?.grandTotalPaise ?? 0,
            cartItems: cart,
          }),
        }).catch(() => {});
      }

      if (paymentMethod === "cod") {
        setConfirmedOrder(data);
        clearCart();
        trackEvent({
          event: "purchase",
          eventId: data.purchaseEventId,
          params: { order_number: data.orderNumber, value_paise: data.totals.grandTotalPaise },
        });
      } else {
        setPendingOrder(data);
      }
    } catch {
      setErrorMsg("Network error submitting order.");
    } finally {
      setSubmitting(false);
    }
  };

  const simulatePayment = async (outcome: "success" | "fail") => {
    if (!pendingOrder) return;
    setErrorMsg("");
    setSubmitting(true);
    try {
      const res = await fetch("/api/ym/payments/razorpay/verify", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          orderNumber: pendingOrder.orderNumber,
          razorpayOrderId: pendingOrder.razorpayOrder?.razorpayOrderId,
          simulateLocalTest: outcome,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.verified) {
        setErrorMsg(data.message || "Payment failed. You can retry safely.");
        return;
      }
      setConfirmedOrder({
        orderNumber: pendingOrder.orderNumber,
        paymentMethod: "razorpay",
        paymentStatus: "paid",
        totals: pendingOrder.totals,
        purchaseEventId: pendingOrder.purchaseEventId,
      });
      setPendingOrder(null);
      clearCart();
      trackEvent({
        event: "purchase",
        eventId: pendingOrder.purchaseEventId,
        params: { order_number: pendingOrder.orderNumber, value_paise: pendingOrder.totals.grandTotalPaise },
      });
    } catch {
      setErrorMsg("Verification failed. Please retry.");
    } finally {
      setSubmitting(false);
    }
  };

  if (confirmedOrder) {
    return (
      <div className="ym-container py-14 max-w-[680px]">
        <div className="bg-[#F4F4F4] rounded-[6px] p-8 space-y-5">
          <CheckCircle2 className="w-10 h-10 text-[#166534]" strokeWidth={1.75} />
          <p className="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">
            ORDER CONFIRMED · {confirmedOrder.paymentStatus.toUpperCase()}
          </p>
          <h1 className="text-[32px] font-extrabold tracking-[-0.03em] text-[#101010]">
            Thank you. Order {confirmedOrder.orderNumber}
          </h1>
          <p className="text-[15px] text-[#525252]">
            Your order is recorded in PostgreSQL with atomic inventory commitment. Keep your order number and email/phone to track status or print your GST invoice.
          </p>
          <div className="bg-white border border-[#e5e5e5] rounded-[4px] p-4 space-y-2 text-[14px]">
            <div className="flex justify-between">
              <span className="text-[#525252]">Total payable</span>
              <span className="font-extrabold tabular-nums">{formatInr(confirmedOrder.totals.grandTotalPaise)}</span>
            </div>
            <div className="flex justify-between text-[12px] text-[#525252]">
              <span>GST ({confirmedOrder.totals.taxMode === "intra_state" ? "CGST + SGST" : "IGST"}) included</span>
              <span className="tabular-nums">{formatInr(confirmedOrder.totals.totalTaxPaise)}</span>
            </div>
            <div className="flex justify-between text-[12px] text-[#525252]">
              <span>Method</span>
              <span className="font-semibold uppercase">{confirmedOrder.paymentMethod}</span>
            </div>
          </div>
          <div className="flex flex-wrap gap-3">
            <Link
              href={`/track?orderNumber=${encodeURIComponent(confirmedOrder.orderNumber)}`}
              className="h-12 px-6 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2"
            >
              Track & view invoice <ArrowRight className="w-4 h-4" />
            </Link>
            <Link
              href="/shop"
              className="h-12 px-5 border border-[#101010] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center"
            >
              Continue shopping
            </Link>
          </div>
        </div>
      </div>
    );
  }

  if (pendingOrder) {
    return (
      <div className="ym-container py-14 max-w-[600px]">
        <div className="border border-[#e5e5e5] rounded-[6px] p-8 space-y-5 bg-white">
          <div className="flex items-center gap-2 text-[12px] font-bold uppercase tracking-[0.1em] text-[#15499A]">
            <Lock className="w-4 h-4" /> Razorpay Test Mode (Local Adapter)
          </div>
          <h1 className="text-[28px] font-extrabold tracking-[-0.03em]">
            Complete payment · {formatInr(pendingOrder.totals.grandTotalPaise)}
          </h1>
          <p className="text-[14px] text-[#525252]">
            Order <strong>{pendingOrder.orderNumber}</strong> has stock reserved for 15 minutes. Live UPI/Card/Netbanking requires Razorpay credentials; below runs genuine server-side HMAC-SHA256 verification.
          </p>
          <p className="text-[12px] bg-[#F4F4F4] p-3 rounded-[4px] font-mono">
            Razorpay Order ID: {pendingOrder.razorpayOrder?.razorpayOrderId}
          </p>
          {errorMsg && (
            <div className="bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] p-3 rounded-[4px] text-[13px] font-semibold flex items-center gap-2">
              <AlertCircle className="w-4 h-4 shrink-0" />
              {errorMsg}
            </div>
          )}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
            <button
              type="button"
              disabled={submitting}
              onClick={() => void simulatePayment("success")}
              className="h-12 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer"
            >
              {submitting ? "Verifying..." : "Verify Test Payment (Success)"}
            </button>
            <button
              type="button"
              disabled={submitting}
              onClick={() => void simulatePayment("fail")}
              className="h-12 border border-[#b91c1c] text-[#b91c1c] hover:bg-[#fef2f2] text-[14px] font-bold rounded-[4px] cursor-pointer"
            >
              Simulate Failed Payment
            </button>
          </div>
        </div>
      </div>
    );
  }

  if (cart.length === 0) {
    return (
      <div className="ym-container py-16 text-center space-y-4">
        <h1 className="text-[28px] font-extrabold">Your bag is empty</h1>
        <Link href="/drops" className="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-bold rounded-[4px] inline-flex items-center">
          Browse Fresh Drops
        </Link>
      </div>
    );
  }

  const totals = quote?.totals;

  return (
    <div className="ym-container py-8 lg:py-12">
      <div className="flex items-center justify-between border-b border-[#e5e5e5] pb-5 mb-8">
        <div>
          <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">GUEST CHECKOUT</p>
          <h1 className="text-[28px] lg:text-[36px] font-extrabold tracking-[-0.03em]">
            Secure checkout
          </h1>
        </div>
        <span className="inline-flex items-center gap-1.5 text-[12px] font-bold text-[#166534]">
          <ShieldCheck className="w-4 h-4" /> Server-verified totals
        </span>
      </div>

      {errorMsg && (
        <div className="mb-6 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] p-4 rounded-[4px] text-[14px] font-semibold flex items-center gap-2">
          <AlertCircle className="w-5 h-5 shrink-0" />
          {errorMsg}
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-10">
        <form onSubmit={handleCheckoutSubmit} className="lg:col-span-7 space-y-8">
          {/* Contact */}
          <section className="space-y-3">
            <h2 className="text-[16px] font-extrabold">1. Contact details</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <input required type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="Email address" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
              <input required type="tel" value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="Phone (10-digit Indian mobile)" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            </div>
            <label className="flex items-center gap-2 text-[13px] text-[#525252] cursor-pointer">
              <input type="checkbox" checked={consentMarketing} onChange={(e) => setConsentMarketing(e.target.checked)} className="w-4 h-4 accent-[#101010]" />
              Email me only if my checkout expires (optional; unsubscribe anytime)
            </label>
          </section>

          {/* Address */}
          <section className="space-y-3">
            <h2 className="text-[16px] font-extrabold">2. Delivery address</h2>
            <input required value={fullName} onChange={(e) => setFullName(e.target.value)} placeholder="Full name" className="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input required value={line1} onChange={(e) => setLine1(e.target.value)} placeholder="Flat, house no., street, area" className="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <input value={line2} onChange={(e) => setLine2(e.target.value)} placeholder="Landmark (optional)" className="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <input required value={pincode} onChange={(e) => setPincode(e.target.value.replace(/\D/g, "").slice(0, 6))} placeholder="6-digit PIN" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums" />
              <input required value={city} onChange={(e) => setCity(e.target.value)} placeholder="City" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
              <input required value={stateName} onChange={(e) => setStateName(e.target.value)} placeholder="State" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
            </div>
            {quote?.serviceability && (
              <p className={`text-[13px] font-semibold ${quote.serviceability.serviceable ? "text-[#166534]" : "text-[#b91c1c]"}`}>
                {quote.serviceability.serviceable
                  ? `${quote.serviceability.city}, ${quote.serviceability.state} — ${quote.serviceability.etaLabel}`
                  : quote.serviceability.reason || "PIN code unserviceable."}
              </p>
            )}
            <label className="flex items-center gap-2 text-[13px] font-semibold cursor-pointer pt-1">
              <input type="checkbox" checked={businessInvoice} onChange={(e) => setBusinessInvoice(e.target.checked)} className="w-4 h-4 accent-[#101010]" />
              I need a GST business invoice
            </label>
            {businessInvoice && (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <input value={businessName} onChange={(e) => setBusinessName(e.target.value)} placeholder="Legal business name" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]" />
                <input value={gstin} onChange={(e) => setGstin(e.target.value.toUpperCase())} placeholder="GSTIN (e.g. 27ABCDE1234F1Z5)" className="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] uppercase" />
              </div>
            )}
          </section>

          {/* Shipping */}
          <section className="space-y-3">
            <h2 className="text-[16px] font-extrabold">3. Delivery speed</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <label className={`border rounded-[6px] p-4 flex items-start gap-3 cursor-pointer ${shippingMethod === "standard" ? "border-[#101010] bg-[#F4F4F4]" : "border-[#e5e5e5]"}`}>
                <input type="radio" name="ship" checked={shippingMethod === "standard"} onChange={() => setShippingMethod("standard")} className="mt-1 accent-[#101010]" />
                <div className="text-[13px]">
                  <div className="font-bold">Standard Surface</div>
                  <div className="text-[#525252]">{quote?.serviceability.etaLabel || "3–5 business days"}</div>
                </div>
              </label>
              <label className={`border rounded-[6px] p-4 flex items-start gap-3 cursor-pointer ${!quote?.serviceability.expressAvailable ? "opacity-50 cursor-not-allowed" : shippingMethod === "express" ? "border-[#101010] bg-[#F4F4F4]" : "border-[#e5e5e5]"}`}>
                <input type="radio" name="ship" disabled={!quote?.serviceability.expressAvailable} checked={shippingMethod === "express"} onChange={() => setShippingMethod("express")} className="mt-1 accent-[#101010]" />
                <div className="text-[13px]">
                  <div className="font-bold">Express Air</div>
                  <div className="text-[#525252]">{quote?.serviceability.expressAvailable ? `1–2 days (+${formatInr(quote.serviceability.expressFeePaise ?? 14900)})` : "Unavailable for this PIN"}</div>
                </div>
              </label>
            </div>
          </section>

          {/* Payment */}
          <section className="space-y-3">
            <h2 className="text-[16px] font-extrabold">4. Payment method</h2>
            <div className="space-y-2.5">
              <label className={`border rounded-[6px] p-4 flex items-start gap-3 cursor-pointer ${paymentMethod === "razorpay" ? "border-[#101010] bg-[#F4F4F4]" : "border-[#e5e5e5]"}`}>
                <input type="radio" name="pay" checked={paymentMethod === "razorpay"} onChange={() => setPaymentMethod("razorpay")} className="mt-1 accent-[#101010]" />
                <div className="text-[13px]">
                  <div className="font-bold">Online — UPI, Card, Netbanking (Razorpay Test Mode)</div>
                  <div className="text-[#525252]">Hosted/verified server-side signature flow. No COD fee.</div>
                </div>
              </label>
              <label className={`border rounded-[6px] p-4 flex items-start gap-3 cursor-pointer ${totals && !totals.codAllowed ? "opacity-60" : paymentMethod === "cod" ? "border-[#101010] bg-[#F4F4F4]" : "border-[#e5e5e5]"}`}>
                <input type="radio" name="pay" disabled={Boolean(totals && !totals.codAllowed)} checked={paymentMethod === "cod"} onChange={() => setPaymentMethod("cod")} className="mt-1 accent-[#101010]" />
                <div className="text-[13px]">
                  <div className="font-bold">Cash on Delivery (COD)</div>
                  <div className="text-[#525252]">
                    {totals && !totals.codAllowed
                      ? totals.codBlockReason
                      : "Rule-based COD (+₹49 handling fee where applicable)."}
                  </div>
                </div>
              </label>
            </div>
          </section>

          <button
            type="submit"
            disabled={submitting || Boolean(quote?.serviceability && !quote.serviceability.serviceable) || Boolean(quote?.stockErrors?.length)}
            className="w-full h-14 bg-[#C1FA00] hover:bg-[#b2e600] disabled:bg-[#d4d4d4] text-[#101010] text-[15px] font-extrabold rounded-[4px] cursor-pointer disabled:cursor-not-allowed transition-colors"
          >
            {submitting
              ? "Processing order..."
              : `Pay ${totals ? formatInr(totals.grandTotalPaise) : "now"} · Place order`}
          </button>
          <p className="text-[12px] text-[#666666]">
            Demo store note: GST invoice calculations are configurable and require merchant CA review prior to production launch.
          </p>
        </form>

        {/* Right Summary */}
        <aside className="lg:col-span-5">
          <div className="sticky top-[96px] bg-[#F4F4F4] rounded-[6px] p-6 space-y-5">
            <h2 className="text-[18px] font-extrabold">Order summary</h2>
            <ul className="space-y-3 border-b border-[#d0d0d0] pb-4">
              {cart.map((item) => (
                <li key={item.variantId} className="flex items-center gap-3 text-[13px]">
                  <img src={item.image} alt={item.productTitle} className="w-12 h-12 rounded-[4px] object-cover bg-white shrink-0" />
                  <div className="flex-1 min-w-0">
                    <div className="font-bold truncate">{item.productTitle}</div>
                    <div className="text-[#525252]">{item.variantTitle} × {item.quantity}</div>
                  </div>
                  <span className="font-bold tabular-nums">{formatInr(item.unitPricePaise * item.quantity)}</span>
                </li>
              ))}
            </ul>

            <form onSubmit={applyCoupon} className="flex gap-2">
              <input
                value={couponDraft}
                onChange={(e) => setCouponDraft(e.target.value.toUpperCase())}
                placeholder="Coupon code (e.g. YM10)"
                className="flex-1 h-10 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[13px] uppercase"
              />
              <button type="submit" className="h-10 px-4 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">
                Apply
              </button>
            </form>
            {totals?.couponMessage && (
              <p className={`text-[12px] font-semibold ${totals.couponValid === false ? "text-[#b91c1c]" : "text-[#166534]"}`}>
                {totals.couponMessage}
              </p>
            )}

            {quote?.stockErrors && quote.stockErrors.length > 0 && (
              <div className="text-[12px] text-[#b91c1c] font-semibold space-y-1">
                {quote.stockErrors.map((err) => <p key={err}>{err}</p>)}
              </div>
            )}

            <div className="space-y-2 text-[14px] pt-1">
              <div className="flex justify-between text-[#525252]">
                <span>Subtotal</span>
                <span className="tabular-nums">{formatInr(totals?.subtotalPaise ?? cart.reduce((s, i) => s + i.unitPricePaise * i.quantity, 0))}</span>
              </div>
              {(totals?.bundleDiscountPaise ?? 0) > 0 && (
                <div className="flex justify-between text-[#15499A] font-semibold">
                  <span>Bundle discount (10%)</span>
                  <span className="tabular-nums">−{formatInr(totals!.bundleDiscountPaise)}</span>
                </div>
              )}
              {(totals?.discountPaise ?? 0) > 0 && (
                <div className="flex justify-between text-[#15499A] font-semibold">
                  <span>Coupon ({totals?.couponCode})</span>
                  <span className="tabular-nums">−{formatInr(totals!.discountPaise)}</span>
                </div>
              )}
              <div className="flex justify-between text-[#525252]">
                <span>Shipping</span>
                <span className="tabular-nums">{!totals ? "Calculating..." : totals.shippingPaise === 0 ? "Free" : formatInr(totals.shippingPaise)}</span>
              </div>
              {(totals?.codFeePaise ?? 0) > 0 && (
                <div className="flex justify-between text-[#525252]">
                  <span>COD handling</span>
                  <span className="tabular-nums">{formatInr(totals!.codFeePaise)}</span>
                </div>
              )}
              <div className="border-t border-[#d0d0d0] pt-3 flex justify-between text-[18px] font-extrabold text-[#101010]">
                <span>Total payable</span>
                <span className="tabular-nums">{quoteLoading && !totals ? "Calculating..." : formatInr(totals?.grandTotalPaise ?? cart.reduce((s, i) => s + i.unitPricePaise * i.quantity, 0))}</span>
              </div>
              {totals && (
                <p className="text-[11px] text-[#525252] tabular-nums">
                  Includes GST {formatInr(totals.totalTaxPaise)} ({totals.taxMode === "intra_state" ? `CGST ${formatInr(totals.cgstPaise)} + SGST ${formatInr(totals.sgstPaise)}` : `IGST ${formatInr(totals.igstPaise)}`})
                </p>
              )}
            </div>
          </div>
        </aside>
      </div>
    </div>
  );
}
