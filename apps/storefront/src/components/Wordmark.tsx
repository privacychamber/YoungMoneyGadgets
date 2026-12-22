import React from "react";

export function Wordmark({
  dark = false,
  size = "md",
}: {
  dark?: boolean;
  size?: "sm" | "md" | "lg";
}) {
  const sizeClass =
    size === "sm"
      ? "text-[18px] tracking-[-0.04em]"
      : size === "lg"
      ? "text-[26px] tracking-[-0.045em]"
      : "text-[21px] sm:text-[23px] tracking-[-0.045em]";
  const squareClass = size === "sm" ? "w-[5px] h-[5px]" : size === "lg" ? "w-[7px] h-[7px]" : "w-[6px] h-[6px]";

  return (
    <span className={`inline-flex items-baseline font-extrabold italic select-none leading-none ${sizeClass} ${dark ? "text-white" : "text-[#101010]"}`}>
      <span>YoungMoney</span>
      <span className={`ml-[3px] inline-block bg-[#C1FA00] shrink-0 rounded-[1px] ${squareClass}`} aria-hidden="true" />
    </span>
  );
}
