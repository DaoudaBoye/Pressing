import { expect, test } from "@playwright/test";
import { platformSession, uid } from "./support/api";
import { staffLogin } from "./support/auth";

test("a counter clerk creates a customer and finds them by name or by phone digits", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Clients ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await page.getByRole("link", { name: "Clients" }).click();
  await expect(page.getByText("Aucun client pour l'instant")).toBeVisible();

  await page.getByRole("button", { name: "Nouveau client" }).click();
  const dialog = page.getByRole("dialog", { name: "Nouveau client" });
  await dialog.getByLabel("Nom complet").fill("Aminata Diallo");
  await dialog.getByLabel("Téléphone").fill("77 123 45 67");
  await dialog.getByLabel("Remarques").fill("Pas d'eau de javel");
  await dialog.getByRole("button", { name: "Enregistrer" }).click();
  await expect(dialog).toBeHidden();

  const row = page.getByRole("row", { name: /Aminata Diallo/ });
  await expect(row).toContainText("+221 77 123 45 67");

  // Même numéro : refus avec message clair sur le champ.
  await page.getByRole("button", { name: "Nouveau client" }).click();
  await dialog.getByLabel("Nom complet").fill("Doublon");
  await dialog.getByLabel("Téléphone").fill("771234567");
  await dialog.getByRole("button", { name: "Enregistrer" }).click();
  await expect(dialog.getByText("Un client avec ce numéro existe déjà.")).toBeVisible();
  await dialog.getByRole("button", { name: "Annuler" }).click();

  const search = page.getByLabel("Rechercher un client");
  await search.fill("45 67");
  await expect(row).toBeVisible();
  await search.fill("ndiaye");
  await expect(page.getByText("Aucun client trouvé")).toBeVisible();
  await search.fill("dial");
  await expect(row).toBeVisible();

  // Archiver puis retrouver dans les archivés.
  await row.getByRole("button", { name: "Aminata Diallo" }).click();
  await page.getByRole("dialog", { name: "Aminata Diallo" }).getByRole("button", { name: "Archiver" }).click();
  await expect(row).toBeHidden();
  await page.getByLabel("Clients affichés").selectOption("archived");
  await search.fill("");
  await expect(page.getByRole("row", { name: /Aminata Diallo/ })).toBeVisible();
});
