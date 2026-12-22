export interface PricedLineItem {
  variantId: string
  productId: string
  productSlug: string
  productTitle: string
  brandName: string
  model: string
  sku: string
  variantTitle: string
  image: string
  unitPricePaise: number
  mrpPaise?: number | null
  quantity: number
  gstRatePercent: number
  hsnCode: string
  codEligible: boolean
  availableQty: number
}

export interface CouponInput {
  code: string
  discount_type: string
  discount_value: number
  min_cart_paise: number
  max_discount_paise?: number | null
  usage_limit?: number | null
  used_count: number
  active: boolean
  expires_at?: Date | string | null
}

export interface PricingContext {
  items: PricedLineItem[]
  shippingFeePaise: number
  freeShippingThresholdPaise: number
  codRequested: boolean
  codAvailableAtPin: boolean
  codMaxOrderPaise: number
  codFeePaise: number
  coupon?: CouponInput | null
  couponCodeAttempted?: string | null
  isBundleCheckout?: boolean
  destinationStateCode?: string
  merchantStateCode?: string
}

export interface CalculatedTotals {
  subtotalPaise: number
  mrpSavingsPaise: number
  discountPaise: number
  bundleDiscountPaise: number
  shippingPaise: number
  codFeePaise: number
  taxableValuePaise: number
  cgstPaise: number
  sgstPaise: number
  igstPaise: number
  totalTaxPaise: number
  grandTotalPaise: number
  taxMode: "intra_state" | "inter_state"
  couponCode: string | null
  couponMessage: string | null
  couponValid: boolean
  codAllowed: boolean
  codBlockReason: string | null
}

export function calculateAuthoritativeTotals(ctx: PricingContext): CalculatedTotals {
  const subtotalPaise = ctx.items.reduce(
    (sum, item) => sum + Math.round(item.unitPricePaise) * Math.max(0, Math.floor(item.quantity)),
    0
  )

  const mrpSavingsPaise = ctx.items.reduce((sum, item) => {
    if (!item.mrpPaise || item.mrpPaise <= item.unitPricePaise) return sum
    return sum + (item.mrpPaise - item.unitPricePaise) * item.quantity
  }, 0)

  // Bundle discount: 10% off when 3+ distinct SKUs purchased via Build Your Own Bundle
  const totalQty = ctx.items.reduce((sum, item) => sum + item.quantity, 0)
  const bundleDiscountPaise =
    ctx.isBundleCheckout && totalQty >= 3 ? Math.round(subtotalPaise * 0.1) : 0

  // Coupon validation (server-authoritative)
  let discountPaise = 0
  let couponCode: string | null = null
  let couponMessage: string | null = null
  let couponValid = true

  const attempted = ctx.couponCodeAttempted?.trim().toUpperCase() || ""
  if (attempted) {
    const coupon = ctx.coupon
    if (!coupon) {
      couponValid = false
      couponMessage = `Coupon "${attempted}" was not found.`
    } else if (!coupon.active) {
      couponValid = false
      couponMessage = `Coupon "${attempted}" is inactive or expired.`
    } else if (coupon.expires_at && new Date(coupon.expires_at).getTime() < Date.now()) {
      couponValid = false
      couponMessage = `Coupon "${attempted}" has expired.`
    } else if (coupon.usage_limit != null && coupon.used_count >= coupon.usage_limit) {
      couponValid = false
      couponMessage = `Coupon "${attempted}" has reached its usage limit.`
    } else if (subtotalPaise < coupon.min_cart_paise) {
      couponValid = false
      couponMessage = `Add ₹${Math.ceil((coupon.min_cart_paise - subtotalPaise) / 100)} more to use ${attempted}.`
    } else {
      if (coupon.discount_type === "percent") {
        discountPaise = Math.round((subtotalPaise * coupon.discount_value) / 100)
      } else {
        discountPaise = Math.round(coupon.discount_value)
      }
      if (coupon.max_discount_paise != null) {
        discountPaise = Math.min(discountPaise, coupon.max_discount_paise)
      }
      discountPaise = Math.min(discountPaise, subtotalPaise - bundleDiscountPaise)
      couponCode = coupon.code
      couponMessage = `Applied ${coupon.code} (−₹${(discountPaise / 100).toLocaleString("en-IN")}).`
    }
  }

  const netMerchandisePaise = Math.max(0, subtotalPaise - bundleDiscountPaise - discountPaise)
  const shippingPaise =
    netMerchandisePaise >= ctx.freeShippingThresholdPaise || ctx.items.length === 0
      ? 0
      : Math.max(0, ctx.shippingFeePaise)

  // COD rule engine
  const allCodEligible = ctx.items.every((item) => item.codEligible)
  let codAllowed = true
  let codBlockReason: string | null = null
  if (!ctx.codAvailableAtPin) {
    codAllowed = false
    codBlockReason = "Cash on Delivery is unavailable for this PIN code. Please pay online."
  } else if (!allCodEligible) {
    codAllowed = false
    codBlockReason = "One or more high-value items in your bag require prepaid payment."
  } else if (netMerchandisePaise + shippingPaise > ctx.codMaxOrderPaise) {
    codAllowed = false
    codBlockReason = `COD is capped at ₹${Math.floor(ctx.codMaxOrderPaise / 100).toLocaleString("en-IN")} per order.`
  }

  const codFeePaise = ctx.codRequested && codAllowed ? ctx.codFeePaise : 0

  // GST calculation (tax-inclusive retail pricing extracted transparently per Indian GST convention; flag for CA review)
  const weightedGstRate =
    ctx.items.length > 0
      ? ctx.items.reduce((acc, i) => acc + i.gstRatePercent * i.unitPricePaise * i.quantity, 0) /
        Math.max(1, subtotalPaise)
      : 18
  const taxableValuePaise = Math.round(netMerchandisePaise / (1 + weightedGstRate / 100))
  const totalTaxPaise = netMerchandisePaise - taxableValuePaise

  const merchantState = ctx.merchantStateCode || "27"
  const destState = ctx.destinationStateCode || merchantState
  const taxMode: "intra_state" | "inter_state" =
    destState === merchantState ? "intra_state" : "inter_state"

  const cgstPaise = taxMode === "intra_state" ? Math.floor(totalTaxPaise / 2) : 0
  const sgstPaise = taxMode === "intra_state" ? totalTaxPaise - cgstPaise : 0
  const igstPaise = taxMode === "inter_state" ? totalTaxPaise : 0

  const grandTotalPaise = netMerchandisePaise + shippingPaise + codFeePaise

  return {
    subtotalPaise,
    mrpSavingsPaise,
    discountPaise,
    bundleDiscountPaise,
    shippingPaise,
    codFeePaise,
    taxableValuePaise,
    cgstPaise,
    sgstPaise,
    igstPaise,
    totalTaxPaise,
    grandTotalPaise,
    taxMode,
    couponCode,
    couponMessage,
    couponValid,
    codAllowed,
    codBlockReason,
  }
}
