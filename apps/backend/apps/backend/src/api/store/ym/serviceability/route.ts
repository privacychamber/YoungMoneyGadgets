import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { lookupServiceability } from "../../../../lib/ym-catalog-query"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const pincode = String(req.query.pincode ?? "").trim()
  const result = await lookupServiceability(req.scope, pincode)
  res.json(result)
}
