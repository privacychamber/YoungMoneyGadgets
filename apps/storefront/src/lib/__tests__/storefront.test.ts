import { describe, expect, it } from "vitest";
import { computeSavingsPercent, formatInr, isValidGstin, isValidIndianPincode, slugify } from "../format";
import { expandQueryTerms, fuzzyTokenMatch } from "../search";

describe("format utilities", () => {
  it("formats INR paise with en-IN grouping", () => {
    expect(formatInr(129900)).toBe("₹1,299");
    expect(formatInr(1499900)).toBe("₹14,999");
    expect(formatInr(199950)).toBe("₹1,999.50");
  });

  it("computes verified savings percentage", () => {
    expect(computeSavingsPercent(129900, 299900)).toBe(57);
    expect(computeSavingsPercent(299900, 299900)).toBeNull();
    expect(computeSavingsPercent(150000, null)).toBeNull();
  });

  it("validates Indian 6-digit PIN codes and GSTIN", () => {
    expect(isValidIndianPincode("400013")).toBe(true);
    expect(isValidIndianPincode("012345")).toBe(false);
    expect(isValidIndianPincode("40001")).toBe(false);
    expect(isValidGstin("27ABCDE1234F1Z5")).toBe(true);
    expect(isValidGstin("INVALID")).toBe(false);
    expect(isValidGstin("")).toBe(true);
  });

  it("slugifies cleanly", () => {
    expect(slugify("Fire-Boltt Ninja Call Pro Max!")).toBe("fire-boltt-ninja-call-pro-max");
  });
});

describe("search alias and typo tolerance", () => {
  it("expands Indian electronics aliases", () => {
    expect(expandQueryTerms("airbuds")).toContain("earbuds");
    expect(expandQueryTerms("smart watch")).toContain("smartwatch");
    expect(expandQueryTerms("Fireboltt")).toContain("fire-boltt");
  });

  it("matches minor typos via Levenshtein distance", () => {
    expect(fuzzyTokenMatch("heaphones", "marshall over ear headphones")).toBe(true);
    expect(fuzzyTokenMatch("soundbar", "mivi fort s240 soundbar")).toBe(true);
    expect(fuzzyTokenMatch("zzzzzz", "mivi fort s240 soundbar")).toBe(false);
  });
});
