import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    companyName?: string
    contactName?: string
    email?: string
    phone?: string
    gstin?: string
    productInterest?: string
    quantity?: number
    targetBudgetRupees?: number
    deliveryPincode?: string
    neededBy?: string
    brandingNotes?: string
  }

  const companyName = String(body.companyName ?? "").trim()
  const contactName = String(body.contactName ?? "").trim()
  const email = String(body.email ?? "").trim().toLowerCase()
  const phone = String(body.phone ?? "").trim()
  const productInterest = String(body.productInterest ?? "").trim()
  const quantity = Math.floor(Number(body.quantity ?? 0))
  const deliveryPincode = String(body.deliveryPincode ?? "").trim()

  if (!companyName || !contactName || !email || !phone || !productInterest || quantity < 5) {
    res.status(400).json({ message: "Provide company, contact, product interest, and quantity (min 5 units)." })
    return
  }
  if (!/^[1-9][0-9]{5}$/.test(deliveryPincode)) {
    res.status(400).json({ message: "Provide a valid 6-digit Indian delivery PIN code." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const quoteNumber = `B2B-${new Date().getUTCFullYear()}-${crypto.randomBytes(2).toString("hex").toUpperCase()}`

  const quote = await ym.createYmBusinessQuotes({
    quote_number: quoteNumber,
    company_name: companyName,
    contact_name: contactName,
    email,
    phone,
    gstin: body.gstin?.trim().toUpperCase() || null,
    product_interest: productInterest,
    quantity,
    target_budget_paise: body.targetBudgetRupees ? Math.round(Number(body.targetBudgetRupees) * 100) : null,
    delivery_pincode: deliveryPincode,
    needed_by: body.neededBy?.trim() || null,
    branding_notes: String(body.brandingNotes ?? "").trim(),
    status: "new",
    owner_email: "owner@youngmoneygadgets.in",
  })

  await ym.createYmAuditLogs({
    actor_email: email,
    actor_role: "guest",
    action: "quote.submitted",
    resource_type: "business_quote",
    resource_id: quoteNumber,
    summary: `Bulk enquiry ${quoteNumber} from ${companyName} (${quantity} units).`,
  })

  res.status(201).json({
    ok: true,
    quoteNumber: quote.quote_number,
    status: quote.status,
    message: "Your bulk enquiry is saved. Our B2B team will respond with private tiered pricing.",
  })
}
