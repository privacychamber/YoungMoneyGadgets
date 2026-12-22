"use client";

import React from "react";
import { useStore } from "@/lib/store-context";

export function ConsentBanner() {
  const { consent, setConsent } = useStore();
  if (consent.decided) return null;

  return (
    <div
      role="region"
      aria-label="Privacy and analytics preferences"
      className="fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#e5e5e5] py-3 px-4 no-print"
    >
      <div className="ym-container flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <p className="text-[12px] text-[#525252] max-w-[680px]">
          We use essential storage for your bag and wishlist. Optional analytics (GA4 / Meta) stay off unless you allow them. No personal details are ever sent in analytics URLs.
        </p>
        <div className="flex items-center gap-2 shrink-0">
          <button
            type="button"
            onClick={() => setConsent({ decided: true, analytics: false, marketing: false })}
            className="h-9 px-3 border border-[#d0d0d0] hover:border-[#101010] text-[12px] font-semibold text-[#101010] rounded-[4px] cursor-pointer"
          >
            Essential only
          </button>
          <button
            type="button"
            onClick={() => setConsent({ decided: true, analytics: true, marketing: true })}
            className="h-9 px-3 bg-[#101010] hover:bg-[#262626] text-[12px] font-semibold text-white rounded-[4px] cursor-pointer"
          >
            Accept analytics
          </button>
        </div>
      </div>
    </div>
  );
}
