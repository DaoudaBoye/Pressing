import { expect, test, type Page } from "@playwright/test";
import { platformSession, uid } from "./support/api";
import { staffLogin } from "./support/auth";

/** Catalogue minimal, saisi comme le ferait le propriétaire. */
async function setUpCatalog(page: Page) {
  await page.getByRole("link", { name: "Catalogue et tarifs" }).click();
  await page.getByRole("button", { name: /catalogue type/ }).click();
  await page.getByLabel("Prix Grand boubou, Lavage et repassage").fill("3500");
  await page.getByLabel("Prix Chemise, Lavage et repassage").fill("1000");
  await page.getByRole("button", { name: "Enregistrer les prix" }).click();
  await expect(page.getByText("2 prix enregistrés.")).toBeVisible();

  await page.getByRole("link", { name: "Options" }).click();
  await page.getByRole("button", { name: "Nouvelle option" }).click();
  const option = page.getByRole("dialog", { name: "Nouvelle option" });
  await option.getByLabel("Nom").fill("Express");
  await option.getByLabel("Supplément (%)").fill("50");
  await option.getByRole("button", { name: "Enregistrer" }).click();
  await expect(option).toBeHidden();
}

test("a counter clerk takes an order, prints the ticket, and the customer follows it by QR code", async ({
  page,
  browser,
}) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Réception ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await setUpCatalog(page);

  // 1. Client : introuvable, créé depuis la réception avec le numéro déjà tapé.
  await page.getByRole("link", { name: "Réception" }).click();
  await page.getByLabel("Rechercher le client").fill("77 555 12 34");
  await expect(page.getByText("Aucun client trouvé.")).toBeVisible();
  await page.getByRole("button", { name: "Nouveau client" }).click();
  const customer = page.getByRole("dialog", { name: "Nouveau client" });
  await expect(customer.getByLabel("Téléphone")).toHaveValue("77 555 12 34");
  await customer.getByLabel("Nom complet").fill("Fatou Ndiaye");
  await customer.getByRole("button", { name: "Enregistrer" }).click();
  await expect(page.getByText("Fatou Ndiaye")).toBeVisible();

  // 2. Pièces : deux chemises (deux clics), un grand boubou en express avec une remarque.
  await page.getByRole("button", { name: "Ajouter Chemise" }).click();
  await page.getByRole("button", { name: "Ajouter Chemise" }).click();
  await page.getByRole("button", { name: "Ajouter Grand boubou" }).click();
  const boubou = page.getByRole("listitem", { name: "Ligne Grand boubou" });
  await boubou.getByRole("button", { name: /Express/ }).click();
  await boubou.getByLabel("Remarques Grand boubou").fill("Bazin bleu, tache au col");

  // 3. Total calculé par l'API : 2 × 1 000 + 3 500 + 50 % = 7 250.
  await expect(page.getByLabel("Total de la commande")).toHaveText(/7\s?250\s?FCFA/);
  await page.getByRole("button", { name: "Enregistrer la commande" }).click();

  await expect(page.getByRole("heading", { name: "Commande PLT-00001" })).toBeVisible();
  await expect(page.getByRole("heading", { name: "3 pièces", exact: true })).toBeVisible();
  for (const code of ["PLT-00001-01", "PLT-00001-02", "PLT-00001-03"]) {
    await expect(page.getByText(code, { exact: true })).toBeVisible();
  }
  await expect(page.getByText("Bazin bleu, tache au col")).toBeVisible();

  // Ticket et étiquettes.
  const orderUrl = page.url();
  await page.goto(`${orderUrl}/ticket`);
  const ticket = page.getByRole("region", { name: "Ticket client" });
  await expect(ticket.getByText("PLT-00001", { exact: true })).toBeVisible();
  await expect(ticket.getByText("Fatou Ndiaye")).toBeVisible();
  await expect(ticket.getByRole("img", { name: "QR code de suivi de la commande" })).toBeVisible();
  await expect(page.getByRole("region", { name: /^Étiquette PLT-00001-0/ })).toHaveCount(3);

  // Suivi public, sans connexion ni donnée personnelle.
  await page.goto(orderUrl);
  const trackingPath = await page.getByRole("link", { name: "Page de suivi du client" }).getAttribute("href");
  const visitor = await browser.newContext();
  const publicPage = await visitor.newPage();
  await publicPage.goto(trackingPath!);
  await expect(publicPage.getByRole("heading", { name: "PLT-00001" })).toBeVisible();
  await expect(publicPage.getByText("Reçue", { exact: true })).toBeVisible();
  await expect(publicPage.getByText("Fatou Ndiaye")).toHaveCount(0);
  await visitor.close();

  // Liste et recherche, puis annulation motivée.
  await page
    .getByRole("navigation", { name: "Navigation principale" })
    .getByRole("link", { name: "Commandes" })
    .click();
  await page.getByLabel("Rechercher une commande").fill("555 12");
  await expect(page.getByRole("row", { name: /PLT-00001/ })).toContainText("Fatou Ndiaye");
  await page.getByRole("link", { name: "PLT-00001" }).click();
  await page.getByRole("button", { name: "Annuler" }).click();
  const cancel = page.getByRole("dialog", { name: /Annuler la commande/ });
  await cancel.getByLabel("Motif de l'annulation").fill("Le client a changé d'avis");
  await cancel.getByRole("button", { name: "Annuler la commande" }).click();
  await expect(page.getByRole("status")).toContainText("Le client a changé d'avis");
  await expect(page.getByRole("link", { name: "Ticket et étiquettes" })).toHaveCount(0);
});

test("laundry by the kilo is weighed at the counter and priced by weight", async ({ page }) => {
  const platform = await platformSession();
  const { owner } = await platform.createTenant(`Pressing Kilo ${uid()}`);
  await platform.dispose();

  await staffLogin(page, owner.email, owner.password);
  await page.getByRole("link", { name: "Catalogue et tarifs" }).click();
  await page.getByRole("button", { name: /catalogue type/ }).click();
  await page.getByLabel("Prix Linge au kilo, Lavage et repassage").fill("700");
  await page.getByRole("button", { name: "Enregistrer les prix" }).click();
  await expect(page.getByText("1 prix enregistré")).toBeVisible();

  await page.getByRole("link", { name: "Réception" }).click();
  await page.getByLabel("Rechercher le client").fill("77 600 00 01");
  await page.getByRole("button", { name: "Nouveau client" }).click();
  const customer = page.getByRole("dialog", { name: "Nouveau client" });
  await customer.getByLabel("Nom complet").fill("Awa Diop");
  await customer.getByRole("button", { name: "Enregistrer" }).click();

  // Le sac doit être pesé avant tout calcul : 3,5 kg × 700 FCFA = 2 450 FCFA.
  await page.getByRole("button", { name: "Ajouter Linge au kilo" }).click();
  await expect(page.getByLabel("Total de la commande")).toHaveText("Pesée à saisir");
  await expect(page.getByRole("button", { name: "Enregistrer la commande" })).toBeDisabled();
  await page.getByLabel("Poids Linge au kilo (kg)").fill("3,5");
  await expect(page.getByLabel("Total de la commande")).toHaveText(/2\s?450\s?FCFA/);
  await page.getByRole("button", { name: "Enregistrer la commande" }).click();

  await expect(page.getByRole("heading", { name: /^Commande / })).toBeVisible();
  await expect(page.getByText("3,5 kg de Linge au kilo")).toBeVisible();
  await expect(page.getByRole("heading", { name: "1 pièce", exact: true })).toBeVisible();
});
