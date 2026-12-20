import { expect, test } from "@playwright/test";
import { platformSession, uid } from "./support/api";
import { logout, staffLogin } from "./support/auth";

test("an owner sets up an agency and a cashier, who only sees what the role allows", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Teranga ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await expect(page).toHaveURL(/\/dashboard$/);

  // Nouvelle agence
  await page.getByRole("link", { name: "Paramètres" }).click();
  await expect(page).toHaveURL(/\/settings\/company$/);
  await page.getByRole("link", { name: "Agences" }).click();
  await page.getByRole("button", { name: "Nouvelle agence" }).click();
  const agencyDialog = page.getByRole("dialog", { name: "Nouvelle agence" });
  await agencyDialog.getByLabel("Code").fill("alm");
  await agencyDialog.getByLabel("Nom").fill("Almadies");
  await agencyDialog.getByRole("button", { name: "Enregistrer" }).click();
  await expect(agencyDialog).toBeHidden();
  await expect(page.getByRole("cell", { name: "ALM", exact: true })).toBeVisible();

  // Code déjà pris : l'erreur de l'API s'affiche sur le champ
  await page.getByRole("button", { name: "Nouvelle agence" }).click();
  await agencyDialog.getByLabel("Code").fill("ALM");
  await agencyDialog.getByLabel("Nom").fill("Doublon");
  await agencyDialog.getByRole("button", { name: "Enregistrer" }).click();
  await expect(agencyDialog.getByRole("alert")).toBeVisible();
  await agencyDialog.getByRole("button", { name: "Annuler" }).click();

  // Nouvel employé caissier, rattaché à Almadies
  const cashierEmail = `caisse-${uid()}@e2e.test`;
  await page.getByRole("link", { name: "Employés" }).click();
  await page.getByRole("button", { name: "Nouvel employé" }).click();
  const userDialog = page.getByRole("dialog", { name: "Nouvel employé" });
  await userDialog.getByLabel("Nom complet").fill("Moussa Diop");
  await userDialog.getByLabel("E-mail").fill(cashierEmail);
  await userDialog.getByLabel("Mot de passe initial").fill("Caisse2026");
  await userDialog.getByLabel("Caissier").check();
  await userDialog.getByLabel("Almadies").check();
  await userDialog.getByRole("button", { name: "Enregistrer" }).click();
  await expect(userDialog).toBeHidden();
  await expect(page.getByRole("row", { name: /Moussa Diop/ })).toContainText("Réceptionniste-caissier");

  // Journal d'audit
  await page.getByRole("link", { name: "Journal d'audit" }).click();
  await expect(page.getByRole("cell", { name: "Employé créé" })).toBeVisible();
  await expect(page.getByRole("cell", { name: "Agence créée" })).toBeVisible();

  await logout(page);

  // Le caissier n'a pas accès aux paramètres
  await staffLogin(page, cashierEmail, "Caisse2026");
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(page.getByText("Bonjour, Moussa Diop")).toBeVisible();
  await expect(page.getByText("Almadies")).toBeVisible();
  const nav = page.getByRole("navigation", { name: "Navigation principale" });
  await expect(nav.getByRole("link", { name: "Paramètres" })).toHaveCount(0);
  await page.goto("/settings/users");
  await expect(page.getByText("Vous n'avez pas les droits nécessaires pour consulter cette page.")).toBeVisible();
});

test("an employee changes their password and must use the new one", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Mdp ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await page.getByRole("button", { name: "Menu du compte" }).click();
  await page.getByRole("menuitem", { name: "Mot de passe" }).click();
  await page.getByLabel("Mot de passe actuel").fill("mauvais1");
  await page.getByLabel("Nouveau mot de passe").fill("Nouveau2026");
  await page.getByLabel("Confirmation").fill("Nouveau2026");
  await page.getByRole("button", { name: "Changer le mot de passe" }).click();
  await expect(page.getByText("Le mot de passe actuel est incorrect.")).toBeVisible();

  await page.getByLabel("Mot de passe actuel").fill(owner.password);
  await page.getByRole("button", { name: "Changer le mot de passe" }).click();
  await expect(page.getByText("Mot de passe modifié.")).toBeVisible();

  await logout(page);
  await staffLogin(page, owner.email, "Nouveau2026");
  await expect(page).toHaveURL(/\/dashboard$/);
});
