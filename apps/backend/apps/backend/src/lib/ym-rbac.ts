export type StaffRole = "owner" | "catalog" | "warehouse" | "finance" | "marketing" | "support"

export type AdminPermission =
  | "overview.read"
  | "catalog.write"
  | "cms.write"
  | "inventory.write"
  | "orders.read"
  | "orders.fulfil"
  | "orders.refund"
  | "quotes.manage"
  | "coupons.write"
  | "reviews.moderate"
  | "settings.write"
  | "staff.manage"

const ROLE_MATRIX: Record<StaffRole, AdminPermission[]> = {
  owner: [
    "overview.read",
    "catalog.write",
    "cms.write",
    "inventory.write",
    "orders.read",
    "orders.fulfil",
    "orders.refund",
    "quotes.manage",
    "coupons.write",
    "reviews.moderate",
    "settings.write",
    "staff.manage",
  ],
  catalog: ["overview.read", "catalog.write", "cms.write", "reviews.moderate"],
  warehouse: ["overview.read", "inventory.write", "orders.read", "orders.fulfil"],
  finance: ["overview.read", "orders.read", "orders.refund", "quotes.manage"],
  marketing: ["overview.read", "cms.write", "coupons.write", "reviews.moderate"],
  support: ["overview.read", "orders.read", "quotes.manage", "reviews.moderate"],
}

export function hasPermission(role: string | undefined | null, permission: AdminPermission): boolean {
  if (!role) return false
  const perms = ROLE_MATRIX[role as StaffRole]
  if (!perms) return false
  return perms.includes(permission)
}

export function redactPII(input: unknown): unknown {
  if (typeof input !== "object" || input === null) return input
  if (Array.isArray(input)) return input.map(redactPII)
  const out: Record<string, unknown> = {}
  for (const [k, v] of Object.entries(input)) {
    if (/secret|password|token|signature|gstin|phone|email|card|upi|address/i.test(k)) {
      out[k] = "[REDACTED]"
    } else {
      out[k] = redactPII(v)
    }
  }
  return out
}
