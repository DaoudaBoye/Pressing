import { expect, test } from "@playwright/test";

test("the root redirects to the dashboard", async ({ page }) => {
  await page.goto("/");
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(page.getByRole("heading", { level: 1, name: "Tableau de bord" })).toBeVisible();
});

test("the sidebar only links to delivered modules", async ({ page }) => {
  await page.goto("/dashboard");
  const nav = page.getByRole("navigation", { name: "Navigation principale" });

  await expect(nav.getByRole("link", { name: "Tableau de bord" })).toHaveAttribute("aria-current", "page");
  // Les modules des phases suivantes sont visibles mais non cliquables.
  await expect(nav.getByRole("link", { name: /Réception/ })).toHaveCount(0);
  await expect(nav.getByText("Réception")).toBeVisible();
});

test("the dashboard shows the live API status", async ({ page }) => {
  await page.goto("/dashboard");
  await expect(page.getByText("Opérationnel")).toBeVisible();
  await expect(page.getByText("Base de données")).toBeVisible();
  await expect(page.getByText("Cache Redis")).toBeVisible();
});
