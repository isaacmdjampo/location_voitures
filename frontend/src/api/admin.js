// Espace agence : tableau de bord et gestion des réservations (session administrateur).
import api from "./client";
import { etatReservation } from "../utils/format";

const donnees = (r) => r.data;

export const admin = {
  tableauDeBord: () => api.get("/admin/tableau-de-bord").then(donnees),

  /** Liste filtrée : { vue, q, agence, mode, du, au, tri, page } → { data, meta, compteurs }. */
  reservations: (filtres = {}, options = {}) => api.get("/admin/reservations", { params: filtres, ...options }).then(donnees),
  reservation: (reference) => api.get(`/admin/reservations/${encodeURIComponent(reference)}`).then((r) => r.data.data),

  /** Gestes du comptoir : chaque appel renvoie { message, data: réservation à jour }. */
  demarrer: (reference, etat) => api.post(`/admin/reservations/${encodeURIComponent(reference)}/demarrer`, etat).then(donnees),
  terminer: (reference, etat) => api.post(`/admin/reservations/${encodeURIComponent(reference)}/terminer`, etat).then(donnees),
  encaisser: (reference, methode, note = "") => api.post(`/admin/reservations/${encodeURIComponent(reference)}/encaisser`, { methode, note }).then(donnees),
  annuler: (reference, motif, rembourser) => api.post(`/admin/reservations/${encodeURIComponent(reference)}/annuler`, { motif, rembourser }).then(donnees),
  notes: (reference, notesInternes) => api.put(`/admin/reservations/${encodeURIComponent(reference)}/notes`, { notes_internes: notesInternes }).then(donnees),
};

export const MOYENS_COMPTOIR = [
  { code: "especes", nom: "Espèces" },
  { code: "tpe", nom: "Carte (TPE)" },
  { code: "mobile_money_agence", nom: "Mobile Money" },
];

/** État affiché côté agence : le retard passe avant l'état normal. */
export function etatAdmin(r) {
  if (r?.en_retard) return { texte: r.statut === "en_cours" ? "Retour en retard" : "Client non venu", ton: "retard" };
  return etatReservation(r);
}
