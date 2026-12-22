export type StockState = "in_stock" | "low_stock" | "out_of_stock";

export interface CatalogBrand {
  id: string;
  slug: string;
  name: string;
  displayLabel: string;
  parentBrandSlug?: string | null;
  destinationType: "brand" | "branded_destination" | "filtered_destination" | "range";
  filterCategory?: string | null;
  description: string;
  quickLinkLabel?: string | null;
  sortOrder: number;
  logoText?: string;
}

export interface CatalogCategory {
  id: string;
  slug: string;
  name: string;
  department: string;
  departmentSlug: string;
  image?: string | null;
  description: string;
  hiddenWhenEmpty: boolean;
  sortOrder: number;
  showOnHomeStrip: boolean;
  homeLabel?: string;
  productCount?: number;
}

export interface ProductSpec {
  key: string;
  label: string;
  value: string;
  unit?: string | null;
  filterable?: boolean;
  comparable?: boolean;
}

export interface ProductVariantDTO {
  id: string;
  sku: string;
  barcode?: string | null;
  title: string;
  color?: string | null;
  colorHex?: string | null;
  size?: string | null;
  image: string;
  pricePaise: number;
  mrpPaise?: number | null;
  taxClass: string;
  hsnCode?: string | null;
  gstRatePercent: number;
  weightGrams: number;
  dimensionsCm?: { l: number; w: number; h: number } | null;
  inventoryQty: number;
  reservedQty: number;
  availableQty: number;
  stockState: StockState;
  codEligible: boolean;
  isDemo: boolean;
}

export interface ProductDTO {
  id: string;
  slug: string;
  title: string;
  brandSlug: string;
  brandName: string;
  model: string;
  differentiator: string;
  description: string;
  categorySlug: string;
  categoryName: string;
  departmentSlug: string;
  departmentName: string;
  collections: string[];
  media: { url: string; alt: string; isPrimary?: boolean }[];
  specs: ProductSpec[];
  compatibility: string[];
  boxContents: string[];
  warrantyTerms: string;
  returnsEligibility: string;
  seoTitle?: string;
  seoDescription?: string;
  searchAliases: string[];
  firstPublishedAt: string;
  isTopPick: boolean;
  isDemo: boolean;
  status: "published" | "draft" | "archived";
  variants: ProductVariantDTO[];
  minPricePaise: number;
  maxPricePaise: number;
  defaultVariantId: string;
  availableQty: number;
  stockState: StockState;
  averageRating?: number | null;
  reviewCount: number;
  compatibleSlugs?: string[];
  hasAncVerified?: boolean;
}

export interface CmsSectionDTO {
  id: string;
  key: string;
  type:
    | "hero"
    | "category_strip"
    | "fresh_drops"
    | "under_2k_banner"
    | "editorial_dark"
    | "vibe_grid"
    | "brands_directory"
    | "compare_invite"
    | "business_cta";
  title: string;
  subtitle?: string | null;
  eyebrow?: string | null;
  ctaLabel?: string | null;
  ctaHref?: string | null;
  desktopImage?: string | null;
  mobileImage?: string | null;
  focalPoint?: string | null;
  contrastOverlay?: number;
  visible: boolean;
  sortOrder: number;
  status: "published" | "draft";
  version: number;
  scheduledFrom?: string | null;
  scheduledUntil?: string | null;
  fallbackText?: string | null;
  payload?: Record<string, unknown>;
}

export interface ReviewDTO {
  id: string;
  productSlug: string;
  authorName: string;
  rating: number;
  title: string;
  body: string;
  verifiedPurchase: boolean;
  status: "approved" | "pending" | "rejected";
  createdAt: string;
}

export interface CartItem {
  variantId: string;
  productId: string;
  productSlug: string;
  productTitle: string;
  brandName: string;
  model: string;
  sku: string;
  variantTitle: string;
  color?: string | null;
  image: string;
  unitPricePaise: number;
  mrpPaise?: number | null;
  quantity: number;
  gstRatePercent: number;
  codEligible: boolean;
  availableQty: number;
  isDemo?: boolean;
}

export interface StoreSettingsDTO {
  storeName: string;
  wordmark: string;
  tagline: string;
  supportEmail: string;
  supportPhone: string;
  legalName: string;
  gstin: string;
  stateCode: string;
  stateName: string;
  freeShippingThresholdPaise: number;
  standardShippingPaise: number;
  codMaxOrderPaise: number;
  codFeePaise: number;
  lowStockThreshold: number;
  demoMode: boolean;
  policies: Record<string, { title: string; updatedAt: string; content: string }>;
}

export interface ServiceabilityResult {
  pincode: string;
  serviceable: boolean;
  city?: string;
  state?: string;
  stateCode?: string;
  codAvailable: boolean;
  estimatedDaysMin?: number;
  estimatedDaysMax?: number;
  etaLabel?: string;
  shippingFeePaise: number;
  expressAvailable?: boolean;
  expressFeePaise?: number;
  adapterMode: "local_test" | "shiprocket";
  reason?: string;
}

export interface TotalsBreakdown {
  subtotalPaise: number;
  mrpSavingsPaise: number;
  discountPaise: number;
  bundleDiscountPaise: number;
  shippingPaise: number;
  codFeePaise: number;
  taxableValuePaise: number;
  cgstPaise: number;
  sgstPaise: number;
  igstPaise: number;
  totalTaxPaise: number;
  grandTotalPaise: number;
  taxMode: "intra_state" | "inter_state";
  couponCode?: string | null;
  couponMessage?: string | null;
}
