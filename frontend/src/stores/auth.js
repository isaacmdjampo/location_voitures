// Compte de l'utilisateur connecté (client ou administrateur).
// La session est un cookie httpOnly posé par Laravel : rien de sensible n'est stocké en JavaScript.
import { defineStore } from "pinia";
import api from "../api/client";

export const useAuthStore = defineStore("auth", {
  state: () => ({
    user: null,
    charge: false, // vrai une fois la session vérifiée auprès du serveur
  }),

  getters: {
    connecte: (s) => Boolean(s.user),
    estAdmin: (s) => Boolean(s.user?.est_admin),
    initiales: (s) => (s.user ? `${s.user.prenom?.[0] || ""}${s.user.nom?.[0] || ""}`.toUpperCase() : ""),
  },

  actions: {
    /** Vérifie la session une seule fois (les appels suivants réutilisent la même promesse). */
    charger(forcer = false) {
      if (!forcer && this._chargement) return this._chargement;
      this._chargement = api.get("/auth/moi")
        .then((r) => { this.user = r.data.user; })
        .catch(() => { this.user = null; })
        .finally(() => { this.charge = true; });
      return this._chargement;
    },

    async connexion(identifiants) {
      const { data } = await api.post("/auth/connexion", identifiants);
      this.user = data.user;
      return data;
    },

    async inscription(infos) {
      const { data } = await api.post("/auth/inscription", infos);
      this.user = data.user;
      return data;
    },

    async deconnexion() {
      try { await api.post("/auth/deconnexion"); } finally { this.user = null; }
    },

    async majProfil(infos) {
      const { data } = await api.put("/auth/profil", infos);
      this.user = data.user;
      return data;
    },

    majMotDePasse: (infos) => api.put("/auth/mot-de-passe", infos).then((r) => r.data),
    motDePasseOublie: (email) => api.post("/auth/mot-de-passe/oublie", { email }).then((r) => r.data),
    reinitialiser: (infos) => api.post("/auth/mot-de-passe/reinitialiser", infos).then((r) => r.data),
    renvoyerConfirmation: () => api.post("/auth/email/renvoyer").then((r) => r.data),

    /** `lien` est le chemin signé reçu par e-mail (/api/auth/email/verifier/…). */
    async confirmerEmail(lien) {
      const chemin = String(lien).replace(/^\/api/, "");
      if (!chemin.startsWith("/auth/email/verifier/")) throw new Error("Ce lien de confirmation est invalide.");
      const { data } = await api.get(chemin);
      if (this.user) await this.charger(true);
      return data;
    },
  },
});
