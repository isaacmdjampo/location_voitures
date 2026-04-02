import { defineStore } from "pinia";
import axios from "axios";

export const useAdminStore = defineStore("admin", {
  state: () => ({
    statistiques: {
      totalVoitures: 0,
      enLocation: 0,
      reserves: 0,
      clientsActifs: 0,
    },
    voitures: [],
    demandes: [],
  }),

  actions: {
    async fetchVoitures() {
      try {
        const res = await axios.get("/api/vehicules");
        this.voitures = res.data;

        // Cache local
        localStorage.setItem("voitures", JSON.stringify(this.voitures));
      } catch (e) {
        console.warn("API indisponible, utilisation du cache local");
        this.voitures = JSON.parse(localStorage.getItem("voitures") || "[]");
      }

      // IMPORTANT : recalcul des stats
      this.calculerStatsLocales();
    },

    async fetchDemandes() {
      try {
        const res = await axios.get("/api/reservations");
        this.demandes = res.data;
      } catch (e) {
        console.error("Erreur fetchDemandes", e);
      }
    },

    // ⚠️ fetchStats devient SEULEMENT un helper (ne modifie plus directement statistiques)
    async fetchStats() {
      try {
        const res = await axios.get("/api/admin/stats");

        // On mélange l'API et les stats locales
        this.statistiques = {
          ...this.statistiques,
          ...res.data,
          totalVoitures: this.voitures.length, // toujours basé sur la réalité locale/API
        };
      } catch (e) {
        console.warn("Statistiques API indisponibles, stats locales utilisées");
      }
    },

    calculerStatsLocales() {
      this.statistiques.totalVoitures = this.voitures.length;

      this.statistiques.enLocation = this.voitures.filter(
        (v) => v.status === "enLocation"
      ).length;

      this.statistiques.reserves = this.voitures.filter(
        (v) => v.status === "reserve"
      ).length;
    },

    addVoiture(voiture) {
      this.voitures.push(voiture);
      localStorage.setItem("voitures", JSON.stringify(this.voitures));
      this.calculerStatsLocales();
      this.syncVoitureToAPI(voiture);
    },

    async removeVoiture(id) {
      this.voitures = this.voitures.filter((v) => v.id !== id);
      localStorage.setItem("voitures", JSON.stringify(this.voitures));
      this.calculerStatsLocales();

      try {
        await axios.delete(`/api/vehicules/${id}`);
      } catch (e) {
        console.warn("Suppression API échouée", e);
      }
    },

    async syncVoitureToAPI(voiture) {
      try {
        await axios.post("/api/vehicules", voiture);
      } catch (e) {
        console.warn("Sync API échouée");
      }
    },
  },

  getters: {
    voituresDisponibles: (state) =>
      state.voitures.filter((v) => v.status === "disponible"),
    voituresEnLocation: (state) =>
      state.voitures.filter((v) => v.status === "enLocation"),
    voituresReservees: (state) =>
      state.voitures.filter((v) => v.status === "reserve"),
  },
});
