// Appels de l'API publique (catalogue, agences, référentiels).
import api from "./client";

/** Retire les paramètres vides pour garder des URL propres. */
function nettoyer(params = {}) {
  return Object.fromEntries(Object.entries(params).filter(([, v]) => v !== "" && v !== null && v !== undefined && v !== false));
}

export const catalogue = {
  lister: (params, options = {}) => api.get("/vehicules", { params: nettoyer(params), ...options }).then((r) => r.data),
  filtres: () => api.get("/vehicules/filtres").then((r) => r.data),
  fiche: (id) => api.get(`/vehicules/${encodeURIComponent(id)}`).then((r) => r.data),
  disponibilite: (id, params) => api.get(`/vehicules/${encodeURIComponent(id)}/disponibilite`, { params: nettoyer(params) }).then((r) => r.data),
};

export const referentiel = {
  config: () => api.get("/config").then((r) => r.data),
  agences: () => api.get("/agences").then((r) => r.data.data),
  extras: () => api.get("/extras").then((r) => r.data.data),
  assurances: () => api.get("/assurances").then((r) => r.data.data),
  remises: () => api.get("/remises").then((r) => r.data.data),
  avis: () => api.get("/avis").then((r) => r.data),
};
