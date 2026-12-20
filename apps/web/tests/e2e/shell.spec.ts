import { expect, test } from "@playwright/test";
import { platformSession, uid } from "./support/api";
import { staffLogin } from "./support/auth";

test("an anonymous visitor is sent to the login page", async ({ page }) => {
  await page.goto("/");
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole("heading", { name: "Connexion" })).toBeVisible();
});

test("wrong credentials show the API error on the form", async ({ page }) => {
  await staffLogin(page, `inconnu-${uid()}@e2e.test`, "MauvaisMdp1");
  await expect(page.getByText("Identifiant ou mot de passe incorrect.")).toBeVisible();
  await expect(page).toHaveURL(/\/login$/);
});

test("the shell shows the real session, delivered modules and live API status", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Shell ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(page.getByRole("heading", { level: 1, name: "Tableau de bord" })).toBeVisible();
  await expect(page.getByText(`Bonjour, ${owner.name}`)).toBeVisible();
  await expect(page.getByTestId("company-name")).toHaveText(/Pressing Shell/);

  const nav = page.getByRole("navigation", { name: "Navigation principale" });
  await expect(nav.getByRole("link", { name: "Tableau de bord" })).toHaveAttribute("aria-current", "page");
  await expect(nav.getByRole("link", { name: "Paramètres" })).toBeVisible();
  // Les modules des phases suivantes sont visibles mais non cliquables.
  await expect(nav.getByRole("link", { name: "Réception" })).toBeVisible();
  await expect(nav.getByRole("link", { name: /Production/ })).toHaveCount(0);
  await expect(nav.getByText("Production")).toBeVisible();

  await expect(page.getByText("Opérationnel")).toBeVisible();
  await expect(page.getByText("Base de données")).toBeVisible();
});
