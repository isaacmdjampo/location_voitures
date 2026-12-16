// Mise en forme des montants, dates et libellés.

const TAUX_EUR = 655.957; // parité fixe FCFA / euro

const fcfa = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 });
const eur = new Intl.NumberFormat("fr-FR", { style: "currency", currency: "EUR", maximumFractionDigits: 0 });

/** 35000 → « 35 000 FCFA » (ou « 53 € » si devise EUR). */
export function formatPrix(montant, devise = "XOF") {
  const n = Number(montant) || 0;
  if (devise === "EUR") return eur.format(n / TAUX_EUR);
  return `${fcfa.format(n)} FCFA`;
}

/** Nombre seul, sans devise : 35000 → « 35 000 ». */
export const formatNombre = (n) => fcfa.format(Number(n) || 0);

const LIBELLES = {
  essence: "Essence",
  diesel: "Diesel",
  hybride: "Hybride",
  electrique: "Électrique",
  automatique: "Automatique",
  manuelle: "Manuelle",
};

/** essence → « Essence », electrique → « Électrique ». */
export const libelle = (valeur) => LIBELLES[valeur] || (valeur ? valeur.charAt(0).toUpperCase() + valeur.slice(1) : "");

/** Date + heure locales → « 2026-12-20T10:00 » attendu par l'API. */
export function versApi(date, heure = "10:00") {
  return date ? `${date}T${heure}` : "";
}

/** « 2026-12-20T10:00:00+00:00 » → « sam. 20 déc. » */
export function dateCourte(iso) {
  if (!iso) return "";
  return new Date(iso).toLocaleDateString("fr-FR", { weekday: "short", day: "numeric", month: "short" });
}
