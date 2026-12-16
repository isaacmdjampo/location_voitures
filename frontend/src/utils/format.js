// Mise en forme des montants, dates et libellés.
import { ref } from "vue";

export const TAUX_EUR = 655.957; // parité fixe FCFA / euro
const CLE_DEVISE = "locavia-devise";

const fcfa = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 });
const eur = new Intl.NumberFormat("fr-FR", { style: "currency", currency: "EUR", maximumFractionDigits: 0 });
const normaliser = (d) => (d === "EUR" ? "EUR" : "XOF");

function deviseEnregistree() {
  try {
    const d = localStorage.getItem(CLE_DEVISE);
    return d === "EUR" || d === "XOF" ? d : null;
  } catch {
    return null;
  }
}

/**
 * Devise d'affichage choisie par le visiteur (« XOF » ou « EUR »), partagée par tout le site :
 * tout gabarit qui affiche un prix avec formatPrix / montant / symbole se met à jour quand elle change.
 * Les montants restent calculés et payés en FCFA ; l'euro est une conversion indicative.
 */
export const devise = ref(deviseEnregistree() || "XOF");

export function changerDevise(nouvelle) {
  devise.value = normaliser(nouvelle);
  try {
    localStorage.setItem(CLE_DEVISE, devise.value);
  } catch {
    /* navigation privée : le choix vaut pour la visite */
  }
}

/** Préférence du compte, appliquée seulement si le visiteur n'a rien choisi sur cet appareil. */
export function deviseParDefaut(d) {
  if (d && !deviseEnregistree()) devise.value = normaliser(d);
}

/** 35000 → « 35 000 FCFA » ou « 53 € » selon la devise choisie. */
export function formatPrix(montant, d = devise.value) {
  const n = Number(montant) || 0;
  if (d === "EUR") return eur.format(n / TAUX_EUR);
  return `${fcfa.format(n)} FCFA`;
}

/** Montant sans unité dans la devise choisie : 35000 → « 35 000 » ou « 53 ». */
export function montant(valeur, d = devise.value) {
  const n = Number(valeur) || 0;
  return fcfa.format(d === "EUR" ? n / TAUX_EUR : n);
}

/** Unité de la devise choisie : « FCFA » ou « € ». */
export const symbole = (d = devise.value) => (d === "EUR" ? "€" : "FCFA");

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

// --- Dates côté agence : toujours l'heure d'Abidjan (UTC+0), même si le visiteur est ailleurs ---
const ZONE = "Africa/Abidjan";
const jourIso = new Intl.DateTimeFormat("en-CA", { timeZone: ZONE, year: "numeric", month: "2-digit", day: "2-digit" });
const heureIso = new Intl.DateTimeFormat("en-GB", { timeZone: ZONE, hour: "2-digit", minute: "2-digit", hourCycle: "h23" });

/** Date du jour à Abidjan : « 2026-12-16 ». */
export const aujourdhui = () => jourIso.format(new Date());

/** Minutes écoulées depuis minuit à Abidjan. */
export function minutesMaintenant() {
  const [h, m] = heureIso.format(new Date()).split(":").map(Number);
  return h * 60 + m;
}

/** « 2026-12-16 » + 3 jours → « 2026-12-19 ». */
export function ajouterJours(date, n) {
  const d = new Date(`${date}T12:00:00Z`);
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

/** 570 → « 09:30 ». */
export const versHeure = (minutes) => `${String(Math.floor(minutes / 60)).padStart(2, "0")}:${String(minutes % 60).padStart(2, "0")}`;

/** ISO → « lun. 21 déc. · 10:00 » (heure d'Abidjan). */
export function dateHeure(iso) {
  if (!iso) return "";
  const d = new Date(iso);
  const jour = d.toLocaleDateString("fr-FR", { timeZone: ZONE, weekday: "short", day: "numeric", month: "short" });
  const h = d.toLocaleTimeString("fr-FR", { timeZone: ZONE, hour: "2-digit", minute: "2-digit" });
  return `${jour} · ${h}`;
}

/** ISO → « 21 décembre 2026 ». */
export const dateLongue = (iso) => (iso ? new Date(iso).toLocaleDateString("fr-FR", { timeZone: ZONE, day: "numeric", month: "long", year: "numeric" }) : "");

/** Nombre de jours calendaires (heure d'Abidjan) entre aujourd'hui et la date : 0 = aujourd'hui, 1 = demain. */
export function joursAvant(iso) {
  if (!iso) return 0;
  return Math.round((Date.parse(`${jourIso.format(new Date(iso))}T00:00:00Z`) - Date.parse(`${aujourdhui()}T00:00:00Z`)) / 86400000);
}

/** « Aujourd'hui », « Demain », « Dans 5 jours »… */
export function quand(iso) {
  const n = joursAvant(iso);
  if (n === 0) return "Aujourd'hui";
  if (n === 1) return "Demain";
  if (n > 1) return `Dans ${n} jours`;
  return n === -1 ? "Hier" : `Il y a ${-n} jours`;
}

/** Étiquette d'état d'une réservation, avec un ton pour la couleur (ambre, vert, bleu, gris, rouge). */
export function etatReservation(r) {
  if (!r) return { texte: "", ton: "gris" };
  if (r.statut === "annulee") {
    if (r.payable) return { texte: "Délai de paiement dépassé", ton: "ambre" };
    if (r.statut_paiement === "rembourse") return { texte: "Annulée · remboursée", ton: "rouge" };
    if (r.statut_paiement === "partiellement_rembourse") return { texte: "Annulée · remboursement partiel", ton: "rouge" };
    return { texte: "Annulée", ton: "rouge" };
  }
  if (r.statut === "refusee") return { texte: "Refusée", ton: "rouge" };
  if (r.statut === "en_attente") return r.payable ? { texte: "À payer", ton: "ambre" } : { texte: "En attente", ton: "gris" };
  if (r.statut === "en_cours") return { texte: "En cours", ton: "bleu" };
  if (r.statut === "terminee" || (r.statut === "confirmee" && new Date(r.fin) < new Date())) return { texte: "Terminée", ton: "gris" };
  return { texte: "Confirmée", ton: "vert" };
}
