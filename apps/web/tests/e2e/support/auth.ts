import { expect, type Page } from "@playwright/test";

export async function staffLogin(page: Page, identifier: string, password: string) {
  await page.goto("/login");
  await page.getByLabel("E-mail ou téléphone").fill(identifier);
  await page.getByLabel("Mot de passe").fill(password);
  await page.getByRole("button", { name: "Se connecter" }).click();
}

export async function logout(page: Page) {
  await page.getByRole("button", { name: "Menu du compte" }).click();
  await page.getByRole("menuitem", { name: "Se déconnecter" }).click();
  await expect(page).toHaveURL(/\/login$/);
}
