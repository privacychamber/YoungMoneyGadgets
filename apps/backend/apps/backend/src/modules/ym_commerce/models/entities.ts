import { model } from "@medusajs/framework/utils"

export const YmBrand = model.define("ym_brand", {
  id: model.id().primaryKey(),
  slug: model.text().unique(),
  name: model.text(),
  display_label: model.text(),
  parent_brand_slug: model.text().nullable(),
  destination_type: model.text().default("brand"),
  filter_category: model.text().nullable(),
  description: model.text().default(""),
  quick_link_label: model.text().nullable(),
  sort_order: model.number().default(0),
  active: model.boolean().default(true),
})

export const YmProductMeta = model.define("ym_product_meta", {
  id: model.id().primaryKey(),
  product_id: model.text().unique(),
  slug: model.text().unique(),
  brand_slug: model.text(),
  model: model.text(),
  differentiator: model.text().default(""),
  category_slug: model.text(),
  category_name: model.text(),
  department_slug: model.text(),
  department_name: model.text(),
  collections_json: model.json().nullable(),
  specs_json: model.json().nullable(),
  compatibility_json: model.json().nullable(),
  box_contents_json: model.json().nullable(),
  warranty_terms: model.text().default(""),
  returns_eligibility: model.text().default("7-day replacement for manufacturing defects"),
  seo_title: model.text().default(""),
  seo_description: model.text().default(""),
  search_aliases_json: model.json().nullable(),
  compatible_slugs_json: model.json().nullable(),
  first_published_at: model.dateTime().nullable(),
  is_top_pick: model.boolean().default(false),
  is_demo: model.boolean().default(true),
  has_anc_verified: model.boolean().default(false),
})

export const YmVariantMeta = model.define("ym_variant_meta", {
  id: model.id().primaryKey(),
  variant_id: model.text().unique(),
  product_id: model.text(),
  sku: model.text().unique(),
  barcode: model.text().nullable(),
  color: model.text().nullable(),
  color_hex: model.text().nullable(),
  size: model.text().nullable(),
  image_url: model.text().default(""),
  mrp_paise: model.number().nullable(),
  tax_class: model.text().default("GST_18"),
  hsn_code: model.text().default("8518"),
  gst_rate_percent: model.number().default(18),
  weight_grams: model.number().default(250),
  dimensions_json: model.json().nullable(),
  cod_eligible: model.boolean().default(true),
  reserved_qty: model.number().default(0),
  is_demo: model.boolean().default(true),
})

export const YmCmsSection = model.define("ym_cms_section", {
  id: model.id().primaryKey(),
  key: model.text().unique(),
  type: model.text(),
  title: model.text(),
  subtitle: model.text().nullable(),
  eyebrow: model.text().nullable(),
  cta_label: model.text().nullable(),
  cta_href: model.text().nullable(),
  desktop_image: model.text().nullable(),
  mobile_image: model.text().nullable(),
  focal_point: model.text().default("center"),
  contrast_overlay: model.number().default(35),
  visible: model.boolean().default(true),
  sort_order: model.number().default(0),
  status: model.text().default("published"),
  version: model.number().default(1),
  scheduled_from: model.dateTime().nullable(),
  scheduled_until: model.dateTime().nullable(),
  fallback_text: model.text().nullable(),
  payload_json: model.json().nullable(),
  history_json: model.json().nullable(),
})

export const YmReview = model.define("ym_review", {
  id: model.id().primaryKey(),
  product_slug: model.text(),
  author_name: model.text(),
  customer_id: model.text().nullable(),
  order_number: model.text().nullable(),
  rating: model.number(),
  title: model.text(),
  body: model.text(),
  verified_purchase: model.boolean().default(false),
  status: model.text().default("pending"),
})

export const YmWishlist = model.define("ym_wishlist", {
  id: model.id().primaryKey(),
  share_id: model.text().unique(),
  owner_id: model.text().nullable(),
  title: model.text().default("My YoungMoney Picks"),
  product_slugs_json: model.json().nullable(),
  is_public: model.boolean().default(true),
})

export const YmBackInStock = model.define("ym_back_in_stock", {
  id: model.id().primaryKey(),
  product_slug: model.text(),
  variant_sku: model.text(),
  email: model.text(),
  notified: model.boolean().default(false),
})

export const YmBusinessQuote = model.define("ym_business_quote", {
  id: model.id().primaryKey(),
  quote_number: model.text().unique(),
  company_name: model.text(),
  contact_name: model.text(),
  email: model.text(),
  phone: model.text(),
  gstin: model.text().nullable(),
  product_interest: model.text(),
  quantity: model.number(),
  target_budget_paise: model.number().nullable(),
  delivery_pincode: model.text(),
  needed_by: model.text().nullable(),
  branding_notes: model.text().default(""),
  status: model.text().default("new"),
  owner_email: model.text().default(""),
  internal_notes: model.text().default(""),
  draft_order_id: model.text().nullable(),
  quoted_total_paise: model.number().nullable(),
})

export const YmStoreSetting = model.define("ym_store_setting", {
  id: model.id().primaryKey(),
  key: model.text().unique(),
  value_json: model.json().nullable(),
  updated_by: model.text().default("system"),
})

export const YmPincodeRule = model.define("ym_pincode_rule", {
  id: model.id().primaryKey(),
  prefix: model.text(),
  pincode_exact: model.text().nullable(),
  city: model.text(),
  state: model.text(),
  state_code: model.text(),
  serviceable: model.boolean().default(true),
  cod_available: model.boolean().default(true),
  estimated_days_min: model.number().default(2),
  estimated_days_max: model.number().default(5),
  shipping_fee_paise: model.number().default(7900),
  express_fee_paise: model.number().default(14900),
})

export const YmSerialNumber = model.define("ym_serial_number", {
  id: model.id().primaryKey(),
  serial_no: model.text().unique(),
  sku: model.text(),
  product_title: model.text(),
  order_number: model.text().nullable(),
  customer_email: model.text().nullable(),
  status: model.text().default("in_stock"),
  notes: model.text().default(""),
})

export const YmInventoryMovement = model.define("ym_inventory_movement", {
  id: model.id().primaryKey(),
  sku: model.text(),
  variant_id: model.text(),
  location_name: model.text().default("Mumbai Primary Hub"),
  delta: model.number(),
  on_hand_after: model.number(),
  reason: model.text(),
  reference_id: model.text().nullable(),
  actor_email: model.text().default("system"),
})

export const YmWebhookEvent = model.define("ym_webhook_event", {
  id: model.id().primaryKey(),
  provider: model.text(),
  event_id: model.text().unique(),
  event_type: model.text(),
  order_number: model.text().nullable(),
  status: model.text().default("processed"),
  payload_hash: model.text(),
  summary: model.text().default(""),
})

export const YmAuditLog = model.define("ym_audit_log", {
  id: model.id().primaryKey(),
  actor_email: model.text(),
  actor_role: model.text().default("owner"),
  action: model.text(),
  resource_type: model.text(),
  resource_id: model.text().default(""),
  summary: model.text(),
  metadata_json: model.json().nullable(),
})

export const YmReservation = model.define("ym_reservation", {
  id: model.id().primaryKey(),
  reservation_key: model.text().unique(),
  order_number: model.text(),
  sku: model.text(),
  variant_id: model.text(),
  quantity: model.number(),
  status: model.text().default("active"),
  expires_at: model.dateTime(),
})

export const YmCoupon = model.define("ym_coupon", {
  id: model.id().primaryKey(),
  code: model.text().unique(),
  title: model.text(),
  discount_type: model.text().default("percent"),
  discount_value: model.number(),
  min_cart_paise: model.number().default(0),
  max_discount_paise: model.number().nullable(),
  usage_limit: model.number().nullable(),
  used_count: model.number().default(0),
  active: model.boolean().default(true),
  stackable: model.boolean().default(false),
  expires_at: model.dateTime().nullable(),
})

export const YmOrderExt = model.define("ym_order_ext", {
  id: model.id().primaryKey(),
  order_number: model.text().unique(),
  medusa_order_id: model.text().nullable(),
  customer_id: model.text().nullable(),
  guest_email: model.text(),
  guest_phone: model.text(),
  payment_method: model.text(),
  payment_status: model.text().default("pending"),
  shipment_status: model.text().default("pending"),
  return_status: model.text().default("none"),
  shipping_address_json: model.json(),
  business_name: model.text().nullable(),
  gstin: model.text().nullable(),
  items_json: model.json(),
  totals_json: model.json(),
  coupon_code: model.text().nullable(),
  tracking_number: model.text().nullable(),
  carrier: model.text().nullable(),
  tracking_url: model.text().nullable(),
  razorpay_order_id: model.text().nullable(),
  razorpay_payment_id: model.text().nullable(),
  refunded_paise: model.number().default(0),
  cod_status: model.text().default("not_applicable"),
  cod_collected_paise: model.number().default(0),
  cod_courier_ref: model.text().nullable(),
  cancel_reason: model.text().nullable(),
  notes: model.text().default(""),
  timeline_json: model.json().nullable(),
  is_demo: model.boolean().default(true),
  purchase_event_id: model.text().nullable(),
  idempotency_key: model.text().nullable(),
})

export const YmReturnRequest = model.define("ym_return_request", {
  id: model.id().primaryKey(),
  return_number: model.text().unique(),
  order_number: model.text(),
  customer_email: model.text(),
  reason: model.text(),
  details: model.text().default(""),
  items_json: model.json().nullable(),
  status: model.text().default("requested"),
  refund_paise: model.number().default(0),
  restock_confirmed: model.boolean().default(false),
  inspector_notes: model.text().default(""),
})

export const YmAbandonedCheckout = model.define("ym_abandoned_checkout", {
  id: model.id().primaryKey(),
  session_key: model.text().unique(),
  email: model.text().default(""),
  phone: model.text().default(""),
  consent_marketing: model.boolean().default(false),
  unsubscribed: model.boolean().default(false),
  cart_items_json: model.json().nullable(),
  subtotal_paise: model.number().default(0),
  recovered: model.boolean().default(false),
  recovery_sent_at: model.dateTime().nullable(),
})

export const YmStaffMember = model.define("ym_staff_member", {
  id: model.id().primaryKey(),
  email: model.text().unique(),
  name: model.text(),
  role: model.text().default("support"),
  mfa_enabled: model.boolean().default(false),
  active: model.boolean().default(true),
})
