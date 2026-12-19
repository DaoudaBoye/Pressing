/** Libellés des actions enregistrées par l'API (préfixe = domaine). */
export const actionLabels: Record<string, string> = {
  "auth.login": "Connexion",
  "auth.password_changed": "Mot de passe modifié",
  "company.updated": "Entreprise modifiée",
  "agency.created": "Agence créée",
  "agency.updated": "Agence modifiée",
  "user.created": "Employé créé",
  "user.updated": "Employé modifié",
  "user.activated": "Accès réactivé",
  "user.deactivated": "Accès désactivé",
  "role.created": "Rôle créé",
  "role.updated": "Rôle modifié",
  "role.deleted": "Rôle supprimé",
  "tenant.created": "Entreprise ouverte",
  "tenant.updated": "Entreprise modifiée par le support",
  "tenant.suspended": "Entreprise suspendue",
  "tenant.reactivated": "Entreprise réactivée",
};

export const actionFilters = [
  { value: "", label: "Toutes les actions" },
  { value: "auth.", label: "Connexions et mots de passe" },
  { value: "company.", label: "Entreprise" },
  { value: "agency.", label: "Agences" },
  { value: "user.", label: "Employés" },
  { value: "role.", label: "Rôles" },
  { value: "tenant.", label: "Support SaaS" },
];

export const actorLabels: Record<string, string> = {
  user: "Employé",
  platform_user: "Support SaaS",
  system: "Système",
};
