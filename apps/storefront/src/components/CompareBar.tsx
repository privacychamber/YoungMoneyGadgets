"use client";

import React from "react";
import Link from "next/link";
import { Scale, X, ArrowRight } from "lucide-react";
import { useStore } from "@/lib/store-context";

export function CompareBar() {
  const { compare, clearCompare } = useStore();
  if (compare.length === 0) return null;

  return (
    <div className="fixed bottom-4 left-1/2 -translate-x-1/2 z-30 w-[calc(100%-32px)] max-w-[520px] bg-[#101010] text-white px-4 py-2.5 rounded-[6px] flex items-center justify-between gap-3 border border-white/15">
      <div className="flex items-center gap-2 text-[13px] font-semibold">
        <Scale className="w-4 h-4 text-[#C1FA00]" />
        <span>{compare.length} item{compare.length > 1 ? "s" : ""} selected to compare</span>
      </div>
      <div className="flex items-center gap-2">
        <Link
          href={`/compare?slugs=${compare.join(",")}`}
          className="h-9 px-3 bg-[#C1FA00] text-[#101010] text-[12px] font-bold rounded-[4px] inline-flex items-center gap-1 hover:bg-[#b2e600]"
        >
          Compare
          <ArrowRight className="w-3.5 h-3.5" />
        </Link>
        <button
          type="button"
          onClick={clearCompare}
          aria-label="Clear compare list"
          className="w-9 h-9 flex items-center justify-center text-white/70 hover:text-white cursor-pointer"
        >
          <X className="w-4 h-4" />
        </button>
      </div>
    </div>
  );
}
