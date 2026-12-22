import crypto from "crypto"

export function assertAdapterAllowedInEnv(adapterName: string): void {
  const isProd = process.env.NODE_ENV === "production"
  const allowDemo = process.env.ALLOW_DEMO_ADAPTERS === "true"
  if (isProd && !allowDemo) {
    throw new Error(
      `Refusing to use local test adapter "${adapterName}" in production. Configure real provider credentials.`
    )
  }
}

// ===========================================
// Razorpay Adapter (Test Mode / Local Adapter)
// ===========================================
export interface RazorpayOrderResult {
  razorpayOrderId: string
  amountPaise: number
  currency: "INR"
  mode: "local_test" | "razorpay_live_or_test"
  keyId: string
}

export function createRazorpayOrder(params: {
  orderNumber: string
  amountPaise: number
  receipt?: string
}): RazorpayOrderResult {
  const keyId = process.env.RAZORPAY_KEY_ID || ""
  const keySecret = process.env.RAZORPAY_KEY_SECRET || ""

  if (!keyId || !keySecret || process.env.RAZORPAY_MODE === "local_test") {
    assertAdapterAllowedInEnv("razorpay_local_test")
    const deterministicHash = crypto
      .createHash("sha256")
      .update(`${params.orderNumber}:${params.amountPaise}`)
      .digest("hex")
      .slice(0, 14)
    return {
      razorpayOrderId: `order_demo_${deterministicHash}`,
      amountPaise: params.amountPaise,
      currency: "INR",
      mode: "local_test",
      keyId: "rzp_test_demo_local",
    }
  }

  // Real Razorpay REST call placeholder (credentials required via Secrets Manager)
  throw new Error("Live Razorpay API integration requires provisioned RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET.")
}

export function getRazorpayVerificationSecret(): string {
  return process.env.RAZORPAY_KEY_SECRET || "ym_demo_razorpay_secret_local_only"
}

export function getRazorpayWebhookSecret(): string {
  return process.env.RAZORPAY_WEBHOOK_SECRET || "ym_demo_webhook_secret_local_only"
}

export function signRazorpayPayment(razorpayOrderId: string, razorpayPaymentId: string): string {
  return crypto
    .createHmac("sha256", getRazorpayVerificationSecret())
    .update(`${razorpayOrderId}|${razorpayPaymentId}`)
    .digest("hex")
}

export function verifyRazorpayPaymentSignature(params: {
  razorpayOrderId: string
  razorpayPaymentId: string
  signature: string
}): boolean {
  if (!params.razorpayOrderId || !params.razorpayPaymentId || !params.signature) return false
  const expected = signRazorpayPayment(params.razorpayOrderId, params.razorpayPaymentId)
  const expectedBuf = Buffer.from(expected, "utf8")
  const actualBuf = Buffer.from(params.signature, "utf8")
  if (expectedBuf.length !== actualBuf.length) return false
  return crypto.timingSafeEqual(expectedBuf, actualBuf)
}

export function verifyRazorpayWebhookSignature(rawBody: string, signatureHeader: string): boolean {
  if (!rawBody || !signatureHeader) return false
  const expected = crypto
    .createHmac("sha256", getRazorpayWebhookSecret())
    .update(rawBody)
    .digest("hex")
  const expectedBuf = Buffer.from(expected, "utf8")
  const actualBuf = Buffer.from(signatureHeader, "utf8")
  if (expectedBuf.length !== actualBuf.length) return false
  return crypto.timingSafeEqual(expectedBuf, actualBuf)
}

// ===========================================
// Shipping Adapter (Shiprocket / Local Test)
// ===========================================
export interface ShipmentResult {
  carrier: string
  trackingNumber: string
  trackingUrl: string
  labelUrl: string
  adapterMode: "local_test" | "shiprocket"
}

export function createDeterministicShipment(orderNumber: string, pincode: string): ShipmentResult {
  const mode = process.env.SHIPPING_ADAPTER || "local_test"
  if (mode !== "shiprocket") {
    assertAdapterAllowedInEnv("shiprocket_local_test")
  }
  const suffix = crypto
    .createHash("sha256")
    .update(`${orderNumber}:${pincode}`)
    .digest("hex")
    .slice(0, 10)
    .toUpperCase()
  const awb = `YM${suffix}`
  return {
    carrier: mode === "shiprocket" ? "Shiprocket Courier" : "YoungMoney Test Courier (Simulated)",
    trackingNumber: awb,
    trackingUrl: `/track?orderNumber=${encodeURIComponent(orderNumber)}&awb=${encodeURIComponent(awb)}`,
    labelUrl: `/api/admin/ym/orders/label/${encodeURIComponent(orderNumber)}`,
    adapterMode: mode === "shiprocket" ? "shiprocket" : "local_test",
  }
}
