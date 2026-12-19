import { expect, test } from "@playwright/test";
import { PLATFORM_ADMIN, uid } from "./support/api";
import { staffLogin } from "./support/auth";

test("the SaaS console opens a company, suspends it and reactivates it", async ({ page, browser }) => {
  const id = uid();
  const name = `Pressing Console ${id}`;
  const ownerEmail = `owner-${id}@e2e.test`;

  await page.goto("/platform/tenants");
  await expect(page).toHaveURL(/\/platform\/login$/);
  await page.getByLabel("E-mail").fill(PLATFORM_ADMIN.email);
  await page.getByLabel("Mot de passe").fill(PLATFORM_ADMIN.password);
  await page.getByRole("button", { name: "Se connecter" }).click();
  await expect(page.getByRole("heading", { name: "Entreprises clientes" })).toBeVisible();

  // Ouvrir une entreprise
  await page.getByRole("button", { name: "Ouvrir une entreprise" }).click();
  const dialog = page.getByRole("dialog", { name: "Ouvrir une entreprise" });
  await dialog.getByLabel("Nom commercial").fill(name);
  await dialog.getByLabel("Code").fill("MDN");
  await dialog.getByLabel("Nom", { exact: true }).fill("Médina");
  await dialog.getByLabel("Nom complet").fill("Fatou Sow");
  await dialog.getByLabel("E-mail").nth(1).fill(ownerEmail);
  await dialog.getByLabel("Mot de passe initial").fill("Proprio2026");
  await dialog.getByRole("button", { name: "Ouvrir l'entreprise" }).click();
  await expect(dialog).toBeHidden();

  await page.getByLabel("Rechercher une entreprise").fill(id);
  const row = page.getByRole("row", { name: new RegExp(name) });
  await expect(row).toContainText("Essai gratuit");

  // Suspendre
  await row.getByRole("button", { name }).click();
  const sheet = page.getByRole("dialog", { name });
  await sheet.getByLabel("Motif").fill("Impayé de test");
  await sheet.getByRole("button", { name: "Suspendre" }).click();
  await expect(row).toContainText("Suspendu");

  // Le propriétaire ne peut plus se connecter
  const ownerPage = await (await browser.newContext()).newPage();
  await staffLogin(ownerPage, ownerEmail, "Proprio2026");
  await expect(ownerPage.getByText(/suspendu/i)).toBeVisible();
  await expect(ownerPage).toHaveURL(/\/login$/);

  // Réactiver : l'accès revient
  await row.getByRole("button", { name }).click();
  await page.getByRole("dialog", { name }).getByRole("button", { name: "Réactiver" }).click();
  await expect(row).toContainText("Essai gratuit");

  await staffLogin(ownerPage, ownerEmail, "Proprio2026");
  await expect(ownerPage).toHaveURL(/\/dashboard$/);
  await expect(ownerPage.getByTestId("company-name")).toHaveText(name);
});
