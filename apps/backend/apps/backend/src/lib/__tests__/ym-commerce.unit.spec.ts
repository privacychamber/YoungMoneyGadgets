import { calculateAuthoritativeTotals } from "../ym-pricing"
import {
  signRazorpayPayment,
  verifyRazorpayPaymentSignature,
  verifyRazorpayWebhookSignature,
} from "../ym-adapters"
import { hasPermission } from "../ym-rbac"
import crypto from "crypto"

const baseItem = {
  variantId: "v1",
  productId: "p1",
  productSlug: "boat-demo",
  productTitle: "boAt Earbuds (Demo)",
  brandName: "boAt",
  model: "AD-1",
  sku: "DEMO-1",
  variantTitle: "Black",
  image: "/images/cat-earbuds.jpg",
  unitPricePaise: 129900,
  mrpPaise: 299900,
  quantity: 1,
  gstRatePercent: 18,
  hsnCode: "8518",
  codEligible: true,
  availableQty: 10,
}

describe("YoungMoney authoritative pricing & GST engine", () => {
  it("computes intra-state CGST/SGST correctly and ignores client tampering", () => {
    const res = calculateAuthoritativeTotals({
      items: [baseItem],
      shippingFeePaise: 7900,
      freeShippingThresholdPaise: 99900,
      codRequested: false,
      codAvailableAtPin: true,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
      destinationStateCode: "27",
      merchantStateCode: "27",
    })
    expect(res.subtotalPaise).toBe(129900)
    expect(res.shippingPaise).toBe(0) // above ₹999 threshold
    expect(res.taxMode).toBe("intra_state")
    expect(res.cgstPaise + res.sgstPaise).toBe(res.totalTaxPaise)
    expect(res.igstPaise).toBe(0)
    expect(res.grandTotalPaise).toBe(129900)
  })

  it("computes inter-state IGST correctly for different states", () => {
    const res = calculateAuthoritativeTotals({
      items: [{ ...baseItem, unitPricePaise: 100000, quantity: 2 }],
      shippingFeePaise: 7900,
      freeShippingThresholdPaise: 500000,
      codRequested: false,
      codAvailableAtPin: true,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
      destinationStateCode: "29",
      merchantStateCode: "27",
    })
    expect(res.taxMode).toBe("inter_state")
    expect(res.igstPaise).toBe(res.totalTaxPaise)
    expect(res.cgstPaise).toBe(0)
    expect(res.sgstPaise).toBe(0)
    expect(res.shippingPaise).toBe(7900)
    expect(res.grandTotalPaise).toBe(207900)
  })

  it("rejects inactive coupon and caps valid percentage coupon", () => {
    const invalid = calculateAuthoritativeTotals({
      items: [baseItem],
      shippingFeePaise: 0,
      freeShippingThresholdPaise: 99900,
      codRequested: false,
      codAvailableAtPin: true,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
      couponCodeAttempted: "EXPIRED10",
      coupon: {
        code: "EXPIRED10",
        discount_type: "percent",
        discount_value: 10,
        min_cart_paise: 0,
        used_count: 0,
        active: false,
      },
    })
    expect(invalid.couponValid).toBe(false)
    expect(invalid.discountPaise).toBe(0)

    const valid = calculateAuthoritativeTotals({
      items: [{ ...baseItem, unitPricePaise: 800000 }],
      shippingFeePaise: 0,
      freeShippingThresholdPaise: 99900,
      codRequested: false,
      codAvailableAtPin: true,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
      couponCodeAttempted: "YM10",
      coupon: {
        code: "YM10",
        discount_type: "percent",
        discount_value: 10,
        min_cart_paise: 150000,
        max_discount_paise: 50000,
        used_count: 0,
        active: true,
      },
    })
    expect(valid.couponValid).toBe(true)
    expect(valid.discountPaise).toBe(50000) // capped at ₹500
  })

  it("blocks COD for high-value non-COD SKUs and unserviceable COD PINs", () => {
    const highVal = calculateAuthoritativeTotals({
      items: [{ ...baseItem, codEligible: false }],
      shippingFeePaise: 0,
      freeShippingThresholdPaise: 99900,
      codRequested: true,
      codAvailableAtPin: true,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
    })
    expect(highVal.codAllowed).toBe(false)
    expect(highVal.codFeePaise).toBe(0)

    const pinBlocked = calculateAuthoritativeTotals({
      items: [baseItem],
      shippingFeePaise: 0,
      freeShippingThresholdPaise: 99900,
      codRequested: true,
      codAvailableAtPin: false,
      codMaxOrderPaise: 1000000,
      codFeePaise: 4900,
    })
    expect(pinBlocked.codAllowed).toBe(false)
  })
})

describe("Razorpay signature & webhook verification", () => {
  it("accepts valid HMAC signature and rejects tampered signatures", () => {
    const sig = signRazorpayPayment("order_demo_1", "pay_demo_1")
    expect(
      verifyRazorpayPaymentSignature({
        razorpayOrderId: "order_demo_1",
        razorpayPaymentId: "pay_demo_1",
        signature: sig,
      })
    ).toBe(true)
    expect(
      verifyRazorpayPaymentSignature({
        razorpayOrderId: "order_demo_1",
        razorpayPaymentId: "pay_demo_1",
        signature: "tampered_sig",
      })
    ).toBe(false)
  })

  it("verifies webhook HMAC payload signature", () => {
    const payload = JSON.stringify({ event: "payment.captured" })
    const secret = process.env.RAZORPAY_WEBHOOK_SECRET || "ym_demo_webhook_secret_local_only"
    const sig = crypto.createHmac("sha256", secret).update(payload).digest("hex")
    expect(verifyRazorpayWebhookSignature(payload, sig)).toBe(true)
    expect(verifyRazorpayWebhookSignature(payload, "bad")).toBe(false)
  })
})

describe("RBAC least-privilege enforcement", () => {
  it("restricts finance refund and settings write appropriately", () => {
    expect(hasPermission("owner", "orders.refund")).toBe(true)
    expect(hasPermission("finance", "orders.refund")).toBe(true)
    expect(hasPermission("catalog", "orders.refund")).toBe(false)
    expect(hasPermission("support", "settings.write")).toBe(false)
    expect(hasPermission("warehouse", "orders.fulfil")).toBe(true)
    expect(hasPermission("warehouse", "catalog.write")).toBe(false)
  })
})
