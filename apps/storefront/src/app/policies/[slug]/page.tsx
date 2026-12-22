import React from "react";
import { notFound } from "next/navigation";
import { fetchBootstrap } from "@/lib/api";

export const dynamic = "force-dynamic";

export default async function PolicyPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const boot = await fetchBootstrap().catch(() => null);
  const policy = boot?.store?.policies?.[slug];
  if (!policy) notFound();

  return (
    <article className="ym-container py-12 lg:py-16 max-w-[740px] space-y-4">
      <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">
        POLICY · EDITABLE IN ADMIN
      </p>
      <h1 className="text-[32px] font-extrabold tracking-[-0.03em]">{policy.title}</h1>
      <p className="text-[15px] text-[#525252] leading-relaxed whitespace-pre-line">{policy.content}</p>
    </article>
  );
}
