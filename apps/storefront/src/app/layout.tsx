import type { Metadata } from "next";
import { Manrope } from "next/font/google";
import "./globals.css";
import { StoreProvider } from "@/lib/store-context";
import { Header } from "@/components/Header";
import { Footer } from "@/components/Footer";
import { CartDrawer } from "@/components/CartDrawer";
import { CompareBar } from "@/components/CompareBar";
import { ConsentBanner } from "@/components/ConsentBanner";
import { fetchBootstrap } from "@/lib/api";
import type { StoreSettingsDTO } from "@/lib/types";

const manrope = Manrope({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800"],
  variable: "--font-manrope",
  display: "swap",
});

export const dynamic = "force-dynamic";

export const metadata: Metadata = {
  title: {
    default: "YoungMoney Gadgets — Tech That Gets You.",
    template: "%s | YoungMoney Gadgets",
  },
  description:
    "Indian multi-brand electronics store for earbuds, headphones, speakers, soundbars, smartwatches, dash cams, and power banks.",
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000"),
  openGraph: {
    title: "YoungMoney Gadgets — Tech That Gets You.",
    description: "Bold, honest-spec audio, wearables, power, and desk gear across India.",
    type: "website",
    locale: "en_IN",
  },
  robots:
    process.env.ALLOW_DEMO_CATALOG === "true"
      ? { index: false, follow: false }
      : { index: true, follow: true },
};

const FALLBACK_STORE: StoreSettingsDTO = {
  storeName: "YoungMoney Gadgets",
  wordmark: "YoungMoney",
  tagline: "Tech That Gets You.",
  supportEmail: "support@youngmoneygadgets.in",
  supportPhone: "+91 22 4000 0000",
  legalName: "YoungMoney Gadgets",
  gstin: "",
  stateCode: "27",
  stateName: "Maharashtra",
  freeShippingThresholdPaise: 99900,
  standardShippingPaise: 7900,
  codMaxOrderPaise: 1000000,
  codFeePaise: 4900,
  lowStockThreshold: 5,
  demoMode: true,
  policies: {},
};

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  let bootstrap = {
    store: FALLBACK_STORE,
    brands: [] as Awaited<ReturnType<typeof fetchBootstrap>>["brands"],
    categories: [] as Awaited<ReturnType<typeof fetchBootstrap>>["categories"],
    under2kCount: 0,
    quickLinks: [] as { label: string; href: string }[],
  };

  try {
    bootstrap = await fetchBootstrap();
  } catch {
    // Keep layout rendering safely if backend is briefly restarting
  }

  return (
    <html lang="en-IN" className={manrope.variable}>
      <body className="min-h-screen flex flex-col bg-white text-[#101010] antialiased">
        <StoreProvider>
          <a
            href="#main-content"
            className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:bg-[#C1FA00] focus:text-[#101010] focus:px-4 focus:py-2 focus:font-bold focus:rounded-[4px]"
          >
            Skip to content
          </a>
          <Header
            brands={bootstrap.brands}
            categories={bootstrap.categories}
            under2kCount={bootstrap.under2kCount}
            quickLinks={bootstrap.quickLinks}
          />
          <main id="main-content" className="flex-1 w-full">
            {children}
          </main>
          <Footer store={bootstrap.store} />
          <CartDrawer />
          <CompareBar />
          <ConsentBanner />
        </StoreProvider>
      </body>
    </html>
  );
}
