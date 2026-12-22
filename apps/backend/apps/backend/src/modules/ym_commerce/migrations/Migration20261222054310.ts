import { Migration } from "@medusajs/framework/mikro-orm/migrations";

export class Migration20261222054310 extends Migration {

  override async up(): Promise<void> {
    this.addSql(`alter table if exists "ym_wishlist" drop constraint if exists "ym_wishlist_share_id_unique";`);
    this.addSql(`alter table if exists "ym_webhook_event" drop constraint if exists "ym_webhook_event_event_id_unique";`);
    this.addSql(`alter table if exists "ym_variant_meta" drop constraint if exists "ym_variant_meta_sku_unique";`);
    this.addSql(`alter table if exists "ym_variant_meta" drop constraint if exists "ym_variant_meta_variant_id_unique";`);
    this.addSql(`alter table if exists "ym_store_setting" drop constraint if exists "ym_store_setting_key_unique";`);
    this.addSql(`alter table if exists "ym_staff_member" drop constraint if exists "ym_staff_member_email_unique";`);
    this.addSql(`alter table if exists "ym_serial_number" drop constraint if exists "ym_serial_number_serial_no_unique";`);
    this.addSql(`alter table if exists "ym_return_request" drop constraint if exists "ym_return_request_return_number_unique";`);
    this.addSql(`alter table if exists "ym_reservation" drop constraint if exists "ym_reservation_reservation_key_unique";`);
    this.addSql(`alter table if exists "ym_product_meta" drop constraint if exists "ym_product_meta_slug_unique";`);
    this.addSql(`alter table if exists "ym_product_meta" drop constraint if exists "ym_product_meta_product_id_unique";`);
    this.addSql(`alter table if exists "ym_order_ext" drop constraint if exists "ym_order_ext_order_number_unique";`);
    this.addSql(`alter table if exists "ym_coupon" drop constraint if exists "ym_coupon_code_unique";`);
    this.addSql(`alter table if exists "ym_cms_section" drop constraint if exists "ym_cms_section_key_unique";`);
    this.addSql(`alter table if exists "ym_business_quote" drop constraint if exists "ym_business_quote_quote_number_unique";`);
    this.addSql(`alter table if exists "ym_brand" drop constraint if exists "ym_brand_slug_unique";`);
    this.addSql(`alter table if exists "ym_abandoned_checkout" drop constraint if exists "ym_abandoned_checkout_session_key_unique";`);
    this.addSql(`create table if not exists "ym_abandoned_checkout" ("id" text not null, "session_key" text not null, "email" text not null default '', "phone" text not null default '', "consent_marketing" boolean not null default false, "unsubscribed" boolean not null default false, "cart_items_json" jsonb null, "subtotal_paise" integer not null default 0, "recovered" boolean not null default false, "recovery_sent_at" timestamptz null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_abandoned_checkout_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_abandoned_checkout_session_key_unique" ON "ym_abandoned_checkout" ("session_key") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_abandoned_checkout_deleted_at" ON "ym_abandoned_checkout" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_audit_log" ("id" text not null, "actor_email" text not null, "actor_role" text not null default 'owner', "action" text not null, "resource_type" text not null, "resource_id" text not null default '', "summary" text not null, "metadata_json" jsonb null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_audit_log_pkey" primary key ("id"));`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_audit_log_deleted_at" ON "ym_audit_log" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_back_in_stock" ("id" text not null, "product_slug" text not null, "variant_sku" text not null, "email" text not null, "notified" boolean not null default false, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_back_in_stock_pkey" primary key ("id"));`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_back_in_stock_deleted_at" ON "ym_back_in_stock" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_brand" ("id" text not null, "slug" text not null, "name" text not null, "display_label" text not null, "parent_brand_slug" text null, "destination_type" text not null default 'brand', "filter_category" text null, "description" text not null default '', "quick_link_label" text null, "sort_order" integer not null default 0, "active" boolean not null default true, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_brand_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_brand_slug_unique" ON "ym_brand" ("slug") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_brand_deleted_at" ON "ym_brand" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_business_quote" ("id" text not null, "quote_number" text not null, "company_name" text not null, "contact_name" text not null, "email" text not null, "phone" text not null, "gstin" text null, "product_interest" text not null, "quantity" integer not null, "target_budget_paise" integer null, "delivery_pincode" text not null, "needed_by" text null, "branding_notes" text not null default '', "status" text not null default 'new', "owner_email" text not null default '', "internal_notes" text not null default '', "draft_order_id" text null, "quoted_total_paise" integer null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_business_quote_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_business_quote_quote_number_unique" ON "ym_business_quote" ("quote_number") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_business_quote_deleted_at" ON "ym_business_quote" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_cms_section" ("id" text not null, "key" text not null, "type" text not null, "title" text not null, "subtitle" text null, "eyebrow" text null, "cta_label" text null, "cta_href" text null, "desktop_image" text null, "mobile_image" text null, "focal_point" text not null default 'center', "contrast_overlay" integer not null default 35, "visible" boolean not null default true, "sort_order" integer not null default 0, "status" text not null default 'published', "version" integer not null default 1, "scheduled_from" timestamptz null, "scheduled_until" timestamptz null, "fallback_text" text null, "payload_json" jsonb null, "history_json" jsonb null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_cms_section_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_cms_section_key_unique" ON "ym_cms_section" ("key") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_cms_section_deleted_at" ON "ym_cms_section" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_coupon" ("id" text not null, "code" text not null, "title" text not null, "discount_type" text not null default 'percent', "discount_value" integer not null, "min_cart_paise" integer not null default 0, "max_discount_paise" integer null, "usage_limit" integer null, "used_count" integer not null default 0, "active" boolean not null default true, "stackable" boolean not null default false, "expires_at" timestamptz null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_coupon_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_coupon_code_unique" ON "ym_coupon" ("code") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_coupon_deleted_at" ON "ym_coupon" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_inventory_movement" ("id" text not null, "sku" text not null, "variant_id" text not null, "location_name" text not null default 'Mumbai Primary Hub', "delta" integer not null, "on_hand_after" integer not null, "reason" text not null, "reference_id" text null, "actor_email" text not null default 'system', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_inventory_movement_pkey" primary key ("id"));`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_inventory_movement_deleted_at" ON "ym_inventory_movement" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_order_ext" ("id" text not null, "order_number" text not null, "medusa_order_id" text null, "customer_id" text null, "guest_email" text not null, "guest_phone" text not null, "payment_method" text not null, "payment_status" text not null default 'pending', "shipment_status" text not null default 'pending', "return_status" text not null default 'none', "shipping_address_json" jsonb not null, "business_name" text null, "gstin" text null, "items_json" jsonb not null, "totals_json" jsonb not null, "coupon_code" text null, "tracking_number" text null, "carrier" text null, "tracking_url" text null, "razorpay_order_id" text null, "razorpay_payment_id" text null, "refunded_paise" integer not null default 0, "cod_status" text not null default 'not_applicable', "cod_collected_paise" integer not null default 0, "cod_courier_ref" text null, "cancel_reason" text null, "notes" text not null default '', "timeline_json" jsonb null, "is_demo" boolean not null default true, "purchase_event_id" text null, "idempotency_key" text null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_order_ext_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_order_ext_order_number_unique" ON "ym_order_ext" ("order_number") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_order_ext_deleted_at" ON "ym_order_ext" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_pincode_rule" ("id" text not null, "prefix" text not null, "pincode_exact" text null, "city" text not null, "state" text not null, "state_code" text not null, "serviceable" boolean not null default true, "cod_available" boolean not null default true, "estimated_days_min" integer not null default 2, "estimated_days_max" integer not null default 5, "shipping_fee_paise" integer not null default 7900, "express_fee_paise" integer not null default 14900, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_pincode_rule_pkey" primary key ("id"));`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_pincode_rule_deleted_at" ON "ym_pincode_rule" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_product_meta" ("id" text not null, "product_id" text not null, "slug" text not null, "brand_slug" text not null, "model" text not null, "differentiator" text not null default '', "category_slug" text not null, "category_name" text not null, "department_slug" text not null, "department_name" text not null, "collections_json" jsonb null, "specs_json" jsonb null, "compatibility_json" jsonb null, "box_contents_json" jsonb null, "warranty_terms" text not null default '', "returns_eligibility" text not null default '7-day replacement for manufacturing defects', "seo_title" text not null default '', "seo_description" text not null default '', "search_aliases_json" jsonb null, "compatible_slugs_json" jsonb null, "first_published_at" timestamptz null, "is_top_pick" boolean not null default false, "is_demo" boolean not null default true, "has_anc_verified" boolean not null default false, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_product_meta_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_product_meta_product_id_unique" ON "ym_product_meta" ("product_id") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_product_meta_slug_unique" ON "ym_product_meta" ("slug") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_product_meta_deleted_at" ON "ym_product_meta" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_reservation" ("id" text not null, "reservation_key" text not null, "order_number" text not null, "sku" text not null, "variant_id" text not null, "quantity" integer not null, "status" text not null default 'active', "expires_at" timestamptz not null, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_reservation_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_reservation_reservation_key_unique" ON "ym_reservation" ("reservation_key") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_reservation_deleted_at" ON "ym_reservation" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_return_request" ("id" text not null, "return_number" text not null, "order_number" text not null, "customer_email" text not null, "reason" text not null, "details" text not null default '', "items_json" jsonb null, "status" text not null default 'requested', "refund_paise" integer not null default 0, "restock_confirmed" boolean not null default false, "inspector_notes" text not null default '', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_return_request_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_return_request_return_number_unique" ON "ym_return_request" ("return_number") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_return_request_deleted_at" ON "ym_return_request" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_review" ("id" text not null, "product_slug" text not null, "author_name" text not null, "customer_id" text null, "order_number" text null, "rating" integer not null, "title" text not null, "body" text not null, "verified_purchase" boolean not null default false, "status" text not null default 'pending', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_review_pkey" primary key ("id"));`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_review_deleted_at" ON "ym_review" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_serial_number" ("id" text not null, "serial_no" text not null, "sku" text not null, "product_title" text not null, "order_number" text null, "customer_email" text null, "status" text not null default 'in_stock', "notes" text not null default '', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_serial_number_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_serial_number_serial_no_unique" ON "ym_serial_number" ("serial_no") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_serial_number_deleted_at" ON "ym_serial_number" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_staff_member" ("id" text not null, "email" text not null, "name" text not null, "role" text not null default 'support', "mfa_enabled" boolean not null default false, "active" boolean not null default true, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_staff_member_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_staff_member_email_unique" ON "ym_staff_member" ("email") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_staff_member_deleted_at" ON "ym_staff_member" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_store_setting" ("id" text not null, "key" text not null, "value_json" jsonb null, "updated_by" text not null default 'system', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_store_setting_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_store_setting_key_unique" ON "ym_store_setting" ("key") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_store_setting_deleted_at" ON "ym_store_setting" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_variant_meta" ("id" text not null, "variant_id" text not null, "product_id" text not null, "sku" text not null, "barcode" text null, "color" text null, "color_hex" text null, "size" text null, "image_url" text not null default '', "mrp_paise" integer null, "tax_class" text not null default 'GST_18', "hsn_code" text not null default '8518', "gst_rate_percent" integer not null default 18, "weight_grams" integer not null default 250, "dimensions_json" jsonb null, "cod_eligible" boolean not null default true, "reserved_qty" integer not null default 0, "is_demo" boolean not null default true, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_variant_meta_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_variant_meta_variant_id_unique" ON "ym_variant_meta" ("variant_id") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_variant_meta_sku_unique" ON "ym_variant_meta" ("sku") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_variant_meta_deleted_at" ON "ym_variant_meta" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_webhook_event" ("id" text not null, "provider" text not null, "event_id" text not null, "event_type" text not null, "order_number" text null, "status" text not null default 'processed', "payload_hash" text not null, "summary" text not null default '', "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_webhook_event_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_webhook_event_event_id_unique" ON "ym_webhook_event" ("event_id") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_webhook_event_deleted_at" ON "ym_webhook_event" ("deleted_at") WHERE deleted_at IS NULL;`);

    this.addSql(`create table if not exists "ym_wishlist" ("id" text not null, "share_id" text not null, "owner_id" text null, "title" text not null default 'My YoungMoney Picks', "product_slugs_json" jsonb null, "is_public" boolean not null default true, "created_at" timestamptz not null default now(), "updated_at" timestamptz not null default now(), "deleted_at" timestamptz null, constraint "ym_wishlist_pkey" primary key ("id"));`);
    this.addSql(`CREATE UNIQUE INDEX IF NOT EXISTS "IDX_ym_wishlist_share_id_unique" ON "ym_wishlist" ("share_id") WHERE deleted_at IS NULL;`);
    this.addSql(`CREATE INDEX IF NOT EXISTS "IDX_ym_wishlist_deleted_at" ON "ym_wishlist" ("deleted_at") WHERE deleted_at IS NULL;`);
  }

  override async down(): Promise<void> {
    this.addSql(`drop table if exists "ym_abandoned_checkout" cascade;`);

    this.addSql(`drop table if exists "ym_audit_log" cascade;`);

    this.addSql(`drop table if exists "ym_back_in_stock" cascade;`);

    this.addSql(`drop table if exists "ym_brand" cascade;`);

    this.addSql(`drop table if exists "ym_business_quote" cascade;`);

    this.addSql(`drop table if exists "ym_cms_section" cascade;`);

    this.addSql(`drop table if exists "ym_coupon" cascade;`);

    this.addSql(`drop table if exists "ym_inventory_movement" cascade;`);

    this.addSql(`drop table if exists "ym_order_ext" cascade;`);

    this.addSql(`drop table if exists "ym_pincode_rule" cascade;`);

    this.addSql(`drop table if exists "ym_product_meta" cascade;`);

    this.addSql(`drop table if exists "ym_reservation" cascade;`);

    this.addSql(`drop table if exists "ym_return_request" cascade;`);

    this.addSql(`drop table if exists "ym_review" cascade;`);

    this.addSql(`drop table if exists "ym_serial_number" cascade;`);

    this.addSql(`drop table if exists "ym_staff_member" cascade;`);

    this.addSql(`drop table if exists "ym_store_setting" cascade;`);

    this.addSql(`drop table if exists "ym_variant_meta" cascade;`);

    this.addSql(`drop table if exists "ym_webhook_event" cascade;`);

    this.addSql(`drop table if exists "ym_wishlist" cascade;`);
  }

}
