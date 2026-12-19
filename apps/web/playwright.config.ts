import { defineConfig, devices } from "@playwright/test";

/**
 * Tests de bout en bout. Ils exigent l'API Laravel démarrée (NEXT_PUBLIC_API_URL)
 * et lancent eux-mêmes l'application web.
 */
export default defineConfig({
  testDir: "./tests/e2e",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? "github" : "list",
  use: {
    baseURL: "http://localhost:3000",
    locale: "fr-SN",
    timezoneId: "Africa/Dakar",
    trace: "on-first-retry",
  },
  // PW_CHANNEL=chrome permet d’utiliser un Chrome déjà installé plutôt que le Chromium de Playwright.
  projects: [{ name: "chromium", use: { ...devices["Desktop Chrome"], channel: process.env.PW_CHANNEL } }],
  webServer: {
    command: process.env.CI ? "npm run start" : "npm run dev",
    url: "http://localhost:3000/dashboard",
    reuseExistingServer: !process.env.CI,
    timeout: 120_000,
  },
});
