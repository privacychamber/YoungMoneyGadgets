import { Module } from "@medusajs/framework/utils"
import YmCommerceService from "./service"

export const YM_COMMERCE_MODULE = "ymCommerce"

export default Module(YM_COMMERCE_MODULE, {
  service: YmCommerceService,
})
