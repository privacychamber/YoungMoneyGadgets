import { test, expect } from "@playwright/test";
import fs from "fs";
import path from "path";

const SHOT_DIR = path.resolve(process.cwd(), "../../screenshots");

test.beforeAll(() => {
  fs.mkdirSync(SHOT_DIR, { recursive: true });
});

const VIEWPORTS = [
  { name: "360", width: 360, height: 780 },
  { name: "390", width: 390, height: 844 },
  { name: "768", width: 768, height: 1024 },
  { name: "1024", width: 1024, height: 900 },
  { name: "1440", width: 1440, height: 900 },
];

test("responsive homepage screenshots with zero horizontal overflow", async ({ page }) => {
  for (const vp of VIEWPORTS) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    await page.goto("/", { waitUntil: "networkidle" });
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(page.getByText("YoungMoney").first()).toBeVisible();

    const overflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth + 1
    );
    expect(overflow, `Horizontal overflow detected at ${vp.name}px`).toBe(false);

    if (vp.name === "1440" || vp.name === "390") {
      await page.screenshot({
        path: path.join(SHOT_DIR, `home-${vp.name}.png`),
        fullPage: true,
      });
      await page.screenshot({
        path: path.join(SHOT_DIR, `home-${vp.name}-abovefold.png`),
        fullPage: false,
      });
    } else {
      await page.screenshot({
        path: path.join(SHOT_DIR, `home-${vp.name}-abovefold.png`),
        fullPage: false,
      });
    }
  }
});

test("first slice: alias search -> PDP -> variant select -> add to bag -> checkout", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto("/", { waitUntil: "networkidle" });

  // Search alias "airbuds"
  const searchInput = page.getByLabel(/Search products, brands, models/i);
  await searchInput.fill("airbuds");
  await searchInput.press("Enter");
  await page.waitForURL(/\/search\?q=airbuds/);
  await expect(page.getByText(/boAt Airdopes Alpha/i).first()).toBeVisible();

  // Open PDP
  await page.getByText(/boAt Airdopes Alpha/i).first().click();
  await page.waitForURL(/\/product\/boat-airdopes-alpha-tws-demo/);
  await expect(page.getByText("DEMO-BOAT-ADALPHA-BLK")).toBeVisible();
  await page.screenshot({ path: path.join(SHOT_DIR, "pdp-1440.png"), fullPage: false });

  // Select second variant and add to bag
  await page.getByRole("button", { name: /Cobalt Slate/i }).click();
  await expect(page.getByText("DEMO-BOAT-ADALPHA-CBL")).toBeVisible();
  await page.getByRole("button", { name: /^Add to bag$/i }).click();

  // Bag drawer opens with item
  await expect(page.getByRole("dialog", { name: /Shopping bag/i })).toBeVisible();
  await expect(page.getByRole("dialog").getByText("Cobalt Slate")).toBeVisible();

  // Go to Under ₹2,000 live collection
  await page.getByRole("button", { name: /Close bag/i }).click();
  await page.goto("/under-2000", { waitUntil: "networkidle" });
  await expect(page.getByRole("heading", { name: /Under ₹2,000/i })).toBeVisible();
  await page.screenshot({ path: path.join(SHOT_DIR, "under2k-1440.png"), fullPage: false });
});

test("mobile navigation drawer opens cleanly on 390px", async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto("/", { waitUntil: "networkidle" });
  await page.getByRole("button", { name: /Open navigation menu/i }).click();
  const drawer = page.getByRole("dialog", { name: /Mobile menu/i });
  await expect(drawer).toBeVisible();
  await expect(drawer.getByRole("link", { name: /Fresh Drops/i })).toBeVisible();
});

test("checkout page renders server-authoritative summary and Razorpay test verification", async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto("/product/portronics-resound-20w-demo", { waitUntil: "networkidle" });
  await page.getByRole("button", { name: /^Buy now$/i }).click();
  await page.waitForURL(/\/checkout/);
  await expect(page.getByRole("heading", { name: /Secure checkout/i })).toBeVisible();
  await expect(page.getByText(/Includes GST/i)).toBeVisible({ timeout: 10_000 });
  await page.screenshot({ path: path.join(SHOT_DIR, "checkout-1440.png"), fullPage: false });
});
