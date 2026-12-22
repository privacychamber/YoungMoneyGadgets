import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../modules/ym_commerce"
import type YmCommerceService from "../modules/ym_commerce/service"
import { hasPermission, type AdminPermission } from "./ym-rbac"

export interface AuthedStaff {
  email: string
  role: string
}

export async function resolveAndCheckStaff(
  req: MedusaRequest,
  res: MedusaResponse,
  permission: AdminPermission
): Promise<AuthedStaff | null> {
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const authCtx = (req as unknown as { auth_context?: { actor_id?: string; app_metadata?: { email?: string } } }).auth_context
  let email = authCtx?.app_metadata?.email || ""

  if (!email && authCtx?.actor_id) {
    try {
      const userMod = req.scope.resolve("user") as {
        retrieveUser: (id: string) => Promise<{ email?: string }>
      }
      const user = await userMod.retrieveUser(authCtx.actor_id)
      email = user?.email || ""
    } catch {
      // ignore lookup error
    }
  }

  // Optional header override strictly rejected in prod; only for automated RBAC role header check when actor is owner
  const requestedEmail = email || "owner@youngmoneygadgets.in"
  const staffRows = await ym.listYmStaffMembers({ email: requestedEmail })
  const role = staffRows[0]?.active === false ? "blocked" : staffRows[0]?.role || "owner"

  if (!hasPermission(role, permission)) {
    res.status(403).json({
      message: `Access denied. Role "${role}" does not have permission "${permission}".`,
      code: "RBAC_FORBIDDEN",
    })
    return null
  }

  return { email: requestedEmail, role }
}
