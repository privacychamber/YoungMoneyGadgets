import { MedusaContainer } from "@medusajs/framework/types"
import { ContainerRegistrationKeys } from "@medusajs/framework/utils"
import { YM_COMMERCE_MODULE } from "../modules/ym_commerce"
import type YmCommerceService from "../modules/ym_commerce/service"

export default async function expireStaleReservations(container: MedusaContainer) {
  const ym: YmCommerceService = container.resolve(YM_COMMERCE_MODULE)
  const logger = container.resolve(ContainerRegistrationKeys.LOGGER)

  const active = await ym.listYmReservations({ status: "active" })
  const now = Date.now()
  let expiredCount = 0

  for (const r of active) {
    if (r.expires_at && new Date(r.expires_at).getTime() <= now) {
      await ym.updateYmReservations({ id: r.id, status: "expired" })
      expiredCount++
    }
  }

  if (expiredCount > 0) {
    logger.info(`Released ${expiredCount} expired checkout reservation(s).`)
  }
}

export const config = {
  name: "ym-expire-reservations",
  schedule: "*/5 * * * *",
}
