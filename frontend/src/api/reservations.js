// Devis et réservations (avec ou sans compte).
import api from "./client";

export const reservations = {
  /** Devis recalculé par le serveur. `options.signal` permet d'annuler l'appel précédent. */
  devis: (donnees, options = {}) => api.post("/devis", donnees, options).then((r) => r.data.data),
  /** Crée la réservation ; renvoie { message, data, acces: { token, lien } }. */
  creer: (donnees) => api.post("/reservations", donnees).then((r) => r.data),
  /** Suivi : le jeton du lien suffit sans compte. */
  suivre: (reference, token) =>
    api.get(`/reservations/${encodeURIComponent(reference)}`, { headers: token ? { "X-Reservation-Token": token } : {} }).then((r) => r.data.data),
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
