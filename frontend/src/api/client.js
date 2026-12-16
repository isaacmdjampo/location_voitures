// Client HTTP unique vers l'API Laravel.
import axios from "axios";

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || "/api",
  withCredentials: true, // cookie de session Sanctum
  withXSRFToken: true, // renvoie le jeton CSRF (cookie XSRF-TOKEN) sur les requêtes qui modifient des données
  timeout: 15000,
  headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
});

/** Pose le cookie CSRF de Sanctum (à faire avant toute requête qui modifie des données). */
let csrfPret = null;
export function preparerCsrf(forcer = false) {
  if (forcer || !csrfPret) {
    csrfPret = axios.get("/sanctum/csrf-cookie", { withCredentials: true }).catch((e) => { csrfPret = null; throw e; });
  }
  return csrfPret;
}

// Avant chaque requête POST/PUT/PATCH/DELETE, on s'assure que le cookie CSRF existe.
api.interceptors.request.use(async (config) => {
  if (!["get", "head", "options"].includes((config.method || "get").toLowerCase())) await preparerCsrf();
  return config;
});

/**
 * Transforme une erreur axios en message lisible pour l'utilisateur.
 * `erreur.champs` contient les erreurs de validation par champ (422).
 */
api.interceptors.response.use(
  (reponse) => reponse,
  async (erreur) => {
    const statut = erreur.response?.status;
    // Jeton CSRF expiré (419) : on en redemande un et on rejoue la requête une seule fois.
    if (statut === 419 && !erreur.config?.__rejouee) {
      await preparerCsrf(true);
      return api({ ...erreur.config, __rejouee: true });
    }
    const data = erreur.response?.data || {};
    let message;
    if (erreur.code === "ECONNABORTED") message = "Le serveur met trop de temps à répondre. Réessayez dans un instant.";
    else if (!erreur.response) message = "Impossible de joindre le serveur. Vérifiez votre connexion internet.";
    else if (statut === 404) message = "Cet élément est introuvable ou n'est plus disponible.";
    else if (statut === 419) message = "Votre session a expiré. Rechargez la page.";
    else if (statut === 401) message = "Connectez-vous pour continuer.";
    else if (statut === 403) message = data.message || "Vous n'avez pas accès à cette page.";
    else if (statut === 429) message = "Trop de demandes en peu de temps. Patientez quelques secondes.";
    else if (statut === 422) message = data.message || "Certaines informations sont invalides.";
    else if (statut >= 500) message = "Une erreur est survenue de notre côté. Réessayez dans un instant.";
    else message = data.message || "Une erreur inattendue est survenue.";

    erreur.message = message;
    erreur.statut = statut;
    erreur.champs = data.errors || {};
    return Promise.reject(erreur);
  },
);

export default api;
