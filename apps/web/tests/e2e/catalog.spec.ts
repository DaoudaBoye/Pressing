import { expect, test } from "@playwright/test";
import { platformSession, uid } from "./support/api";
import { logout, staffLogin } from "./support/auth";

test("an owner builds the catalog, sets company and agency prices, and a cashier only reads them", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Tarifs ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await page.getByRole("link", { name: "Catalogue et tarifs" }).click();
  await expect(page).toHaveURL(/\/catalog\/prices$/);
  await expect(page.getByText("Catalogue incomplet")).toBeVisible();

  // Catalogue type : articles et prestations, aucun prix.
  await page.getByRole("button", { name: /catalogue type/ }).click();
  await expect(page.getByRole("rowheader", { name: /Grand boubou/ })).toBeVisible();
  const boubouWash = page.getByLabel("Prix Grand boubou, Lavage et repassage");
  await expect(boubouWash).toHaveValue("");

  // Tarif de l'entreprise.
  await boubouWash.fill("3500");
  await page.getByLabel("Prix Chemise, Lavage et repassage").fill("1000");
  await expect(page.getByText("2 prix modifiés, non enregistrés.")).toBeVisible();
  await page.getByRole("button", { name: "Enregistrer les prix" }).click();
  await expect(page.getByText("2 prix enregistrés.")).toBeVisible();
  await expect(boubouWash).toHaveValue(/3\s?500/);

  // Tarif propre à l'agence : le prix de l'entreprise apparaît en filigrane.
  await page.getByLabel("Tarifs affichés").selectOption({ label: "Tarifs propres à Plateau" });
  const agencyCell = page.getByLabel("Prix Grand boubou, Lavage et repassage");
  await expect(agencyCell).toHaveValue("");
  await expect(agencyCell).toHaveAttribute("placeholder", /3\s?500/);
  await agencyCell.fill("4000");
  await page.getByRole("button", { name: "Enregistrer les prix" }).click();
  await expect(page.getByText("1 prix enregistré.")).toBeVisible();

  // Historique : les deux prix sont conservés.
  await page.getByRole("button", { name: "Historique des prix : Grand boubou" }).click();
  const history = page.getByRole("dialog", { name: /Historique des prix/ });
  await expect(history.getByText(/4\s?000\s?FCFA/)).toBeVisible();
  await expect(history.getByText(/3\s?500\s?FCFA/)).toBeVisible();
  await history.getByRole("button", { name: "Fermer" }).click();

  // Nouvelle option.
  await page.getByRole("link", { name: "Options" }).click();
  await page.getByRole("button", { name: "Nouvelle option" }).click();
  const option = page.getByRole("dialog", { name: "Nouvelle option" });
  await option.getByLabel("Nom").fill("Express");
  await option.getByLabel("Supplément (%)").fill("50");
  await option.getByRole("button", { name: "Enregistrer" }).click();
  await expect(page.getByRole("row", { name: /Express/ })).toContainText("+50 %");

  // Un caissier voit les prix mais ne peut pas les modifier.
  const cashierEmail = `caisse-${uid()}@e2e.test`;
  await page.goto("/settings/users");
  await page.getByRole("button", { name: "Nouvel employé" }).click();
  const user = page.getByRole("dialog", { name: "Nouvel employé" });
  await user.getByLabel("Nom complet").fill("Ousmane Ba");
  await user.getByLabel("E-mail").fill(cashierEmail);
  await user.getByLabel("Mot de passe initial").fill("Caisse2026");
  await user.getByLabel("Caissier").check();
  await user.getByLabel("Plateau").check();
  await user.getByRole("button", { name: "Enregistrer" }).click();
  await expect(user).toBeHidden();
  await logout(page);

  await staffLogin(page, cashierEmail, "Caisse2026");
  await page.getByRole("link", { name: "Catalogue et tarifs" }).click();
  await expect(page.getByLabel("Prix Chemise, Lavage et repassage")).toBeDisabled();
  await expect(page.getByRole("button", { name: "Enregistrer les prix" })).toHaveCount(0);
});
