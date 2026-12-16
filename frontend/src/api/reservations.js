// Devis et réservations (avec ou sans compte).
import api from "./client";

export const reservations = {
  /** Devis recalculé par le serveur. `options.signal` permet d'annuler l'appel précédent. */
  devis: (donnees, options = {}) => api.post("/devis", donnees, options).then((r) => r.data.data),
  /** Crée la réservation ; renvoie { message, data, acces: { token, lien } }. */
  creer: (donnees) => api.post("/reservations", donnees).then((r) => r.data),
  /** Suivi : le jeton du lien suffit sans compte. */
  suivre: (reference, token) =>
    api.get(`/reservations/${encodeURIComponent(reference)}`, { headers: entete(token) }).then((r) => r.data.data),
  /** « J'ai perdu mon lien » : le serveur renvoie les liens par e-mail (même réponse si l'adresse est inconnue). */
  retrouver: (email) => api.post("/reservations/retrouver", { email }).then((r) => r.data),
  /** Annulation (gratuite ou avec retenue selon `reservation.annulation`) ; renvoie { message, data }. */
  annuler: (reference, token, motif = "") =>
    api.post(`/reservations/${encodeURIComponent(reference)}/annuler`, motif ? { motif } : {}, { headers: entete(token) }).then((r) => r.data),
};

/** Espace client (connecté) : réservations du compte par onglet. */
export const compte = {
  reservations: (onglet = "a_venir", page = 1, parPage = 8) =>
    api.get("/compte/reservations", { params: { onglet, page, par_page: parPage } }).then((r) => r.data),
};

const entete = (token) => (token ? { "X-Reservation-Token": token } : {});

export const paiements = {
  /** Lance la demande chez l'opérateur ; renvoie { message, paiement: { reference, etape, demo… } }. */
  initier: (reference, token, donnees) =>
    api.post(`/reservations/${encodeURIComponent(reference)}/paiements`, donnees, { headers: entete(token) }).then((r) => r.data),
  /** Valide avec le code, la carte ou la confirmation sur téléphone ; renvoie { message, data: réservation }. */
  confirmer: (paiement, token, saisie = {}) =>
    api.post(`/paiements/${encodeURIComponent(paiement)}/confirmer`, saisie, { headers: entete(token) }).then((r) => r.data),
};

// --- Réservations récentes sur cet appareil (pour retrouver le lien de suivi sans compte) ---
const CLE = "locavia-reservations";
const MAX = 10;

export function reservationsRecentes() {
  try {
    const liste = JSON.parse(localStorage.getItem(CLE) || "[]");
    return Array.isArray(liste) ? liste : [];
  } catch {
    return [];
  }
}

export function memoriserReservation({ reference, token, vehicule, debut }) {
  if (!reference || !token) return;
  const liste = reservationsRecentes().filter((r) => r.reference !== reference);
  liste.unshift({ reference, token, vehicule, debut });
  try {
    localStorage.setItem(CLE, JSON.stringify(liste.slice(0, MAX)));
  } catch {
    /* stockage indisponible : le lien reste dans l'e-mail */
  }
}

export const jetonMemorise = (reference) => reservationsRecentes().find((r) => r.reference === reference)?.token || "";
