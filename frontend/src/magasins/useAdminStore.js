import { defineStore } from "pinia";
import axios from "axios";
import vehiculesData from "../data/vehicules.js";

function normalizeVehicle(vehicle) {
  return {
    ...vehicle,
    prix_jour: vehicle.prix_jour ?? vehicle.prix ?? 0,
    images: vehicle.images?.length ? vehicle.images : vehicle.image ? [vehicle.image] : [],
    places: vehicle.places ?? vehicle.nb_sieges ?? vehicle.sieges ?? 0,
    disponible: vehicle.disponible ?? vehicle.disponibilite ?? true,
    statut: vehicle.statut ?? (vehicle.disponibilite ? "available" : "unavailable"),
  };
}

const demoVehicles = vehiculesData.map((vehicle, index) => {
  const normalized = normalizeVehicle(vehicle);
  const scenarios = ["available", "rented", "reserved", "available", "maintenance", "available", "rented", "available"];
  const status = scenarios[index % scenarios.length];
  return {
    ...normalized,
    statut: status,
    status,
    disponible: status === "available",
    returnDate: status === "rented" ? "2026-09-12" : status === "reserved" ? "2026-09-18" : null,
    returnDays: status === "rented" ? 6 : status === "reserved" ? 12 : null,
    availabilityReason: status === "maintenance" ? "Révision programmée" : null,
    revenue: status === "rented" ? normalized.prix_jour * 6 : status === "reserved" ? normalized.prix_jour * 3 : 0,
  };
});

export const useAdminStore = defineStore("admin", {
  state: () => ({
    statistiques: {
      totalVoitures: 0,
      enLocation: 0,
      reserves: 0,
      clientsActifs: 0,
      disponibles: 0,
      indisponibles: 0,
      revenusLocations: 0,
      revenusReservations: 0,
      revenusTotal: 0,
      demandesEnAttente: 0,
    },
    voitures: [],
    demandes: [
      {
        id: "demo-1",
        client_nom: "Aïcha Koné",
        voiture_nom: demoVehicles[0]?.nom || "Toyota Corolla",
        date_debut: "2026-09-12",
        date_fin: "2026-09-15",
        prix_total: `${demoVehicles[0]?.prix_jour || 48} € / jour`,
        statut: "En attente",
        type: "reservation",
        heure_debut: "09:00",
        heure_fin: "18:00",
        email_repondu: false,
        notes: "Prise en charge à l'agence d'Abidjan.",
      },
      {
        id: "demo-2",
        client_nom: "Marc Kouassi",
        client_email: "marc.kouassi@example.test",
        client_tel: "+225 07 00 00 00 02",
        voiture_nom: demoVehicles[3]?.nom || "BMW X5",
        date_debut: "2026-09-10",
        date_fin: "2026-09-17",
        heure_debut: "10:00",
        heure_fin: "16:00",
        prix_total: `${demoVehicles[3]?.prix_jour || 120} € / jour`,
        statut: "En attente",
        type: "location",
        email_repondu: false,
        notes: "Location longue durée pour déplacement professionnel.",
      },
      {
        id: "demo-3",
        client_nom: "Nadia Yao",
        client_email: "nadia.yao@example.test",
        client_tel: "+225 05 00 00 00 03",
        voiture_nom: demoVehicles[14]?.nom || "Tesla Model 3",
        date_debut: "2026-09-20",
        date_fin: "2026-09-22",
        heure_debut: "08:30",
        heure_fin: "18:00",
        prix_total: `${demoVehicles[14]?.prix_jour || 140} € / jour`,
        statut: "Acceptée",
        type: "reservation",
        email_repondu: true,
        notes: "Réservation confirmée.",
      },
    ],
    messages: [
      {
        id: "contact-demo-1",
        nom: "Sophie Bamba",
        email: "sophie.bamba@example.test",
        phone: "+225 01 00 00 00 04",
        sujet: "Question sur un véhicule",
        message: "La Toyota Corolla est-elle disponible pour le week-end prochain ?",
        statut: "Nouveau",
        created_at: "2026-09-07 09:15",
        repondu: false,
      },
      {
        id: "contact-demo-2",
        nom: "Yann Koffi",
        email: "yann.koffi@example.test",
        phone: "+225 05 00 00 00 05",
        sujet: "Question réservation",
        message: "Je souhaite modifier le lieu de prise en charge.",
        statut: "Répondu",
        created_at: "2026-09-06 14:30",
        repondu: true,
      },
    ],
  }),

  actions: {
    async fetchVoitures() {
      try {
        const res = await axios.get("/api/vehicules");
        const remoteVehicles = Array.isArray(res.data)
          ? res.data.map(normalizeVehicle)
          : [];
        this.voitures = remoteVehicles.length ? remoteVehicles : demoVehicles;

        // Cache local
        localStorage.setItem("voitures", JSON.stringify(this.voitures));
      } catch (e) {
        console.warn("API indisponible, utilisation du cache local");
        const cached = JSON.parse(localStorage.getItem("voitures") || "[]");
        const hasEnrichedState = cached.some((vehicle) => Object.prototype.hasOwnProperty.call(vehicle, "returnDate"));
        this.voitures = cached.length && hasEnrichedState ? cached.map(normalizeVehicle) : demoVehicles;
        if (!hasEnrichedState) localStorage.setItem("voitures", JSON.stringify(this.voitures));
      }

      // IMPORTANT : recalcul des stats
      this.calculerStatsLocales();
    },

    async fetchDemandes() {
      try {
        const res = await axios.get("/api/reservations");
        if (Array.isArray(res.data)) this.demandes = res.data;
      } catch (e) {
        console.error("Erreur fetchDemandes", e);
        if (!Array.isArray(this.demandes) || this.demandes.length === 0) {
          this.demandes = [
            {
              id: "demo-1",
              client_nom: "Aïcha Koné",
              voiture_nom: demoVehicles[0]?.nom || "Toyota Corolla",
              date_debut: "2026-09-12",
              date_fin: "2026-09-15",
              prix_total: `${demoVehicles[0]?.prix_jour || 48} € / jour`,
              statut: "En attente",
              notes: "Prise en charge à l'agence d'Abidjan.",
            },
          ];
        }
      }
    },

    async fetchMessages() {
      try {
        const res = await axios.get("/api/admin/contacts");
        if (Array.isArray(res.data)) this.messages = res.data;
      } catch (e) {
        console.warn("API messages indisponible, utilisation des messages de démonstration");
      }
    },

    markMessageReplied(id) {
      const message = this.messages.find((item) => item.id === id);
      if (!message) return;
      message.repondu = true;
      message.statut = "Répondu";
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
      this.statistiques.disponibles = this.voitures.filter((v) => v.disponible).length;
      this.statistiques.indisponibles = this.voitures.filter((v) => !v.disponible).length;

      this.statistiques.enLocation = this.voitures.filter(
        (v) => ["enLocation", "rented", "louee", "loué"].includes(v.status || v.statut)
      ).length;

      this.statistiques.reserves = this.voitures.filter(
        (v) => ["reserve", "reserved", "reservee", "réservée"].includes(v.status || v.statut)
      ).length;
      this.statistiques.revenusLocations = this.voitures
        .filter((v) => ["rented", "enLocation", "loué"].includes(v.status || v.statut))
        .reduce((total, vehicle) => total + Number(vehicle.revenue || 0), 0);
      this.statistiques.revenusReservations = this.voitures
        .filter((v) => ["reserved", "reserve", "réservée"].includes(v.status || v.statut))
        .reduce((total, vehicle) => total + Number(vehicle.revenue || 0), 0);
      this.statistiques.revenusTotal = this.statistiques.revenusLocations + this.statistiques.revenusReservations;
      this.statistiques.demandesEnAttente = this.demandes.filter((d) => d.statut === "En attente").length;
    },

    addVoiture(voiture) {
      this.voitures.push(normalizeVehicle(voiture));
      localStorage.setItem("voitures", JSON.stringify(this.voitures));
      this.calculerStatsLocales();
      this.syncVoitureToAPI(voiture);
    },

    setVehicleAvailability(id, available) {
      const vehicle = this.voitures.find((item) => item.id === id);
      if (!vehicle) return;
      vehicle.disponible = available;
      vehicle.status = available ? "available" : "maintenance";
      vehicle.statut = vehicle.status;
      vehicle.availabilityReason = available ? null : "Indisponibilité définie par l'administration";
      if (!available) {
        vehicle.returnDate = null;
        vehicle.returnDays = null;
        vehicle.revenue = 0;
      }
      localStorage.setItem("voitures", JSON.stringify(this.voitures));
      this.calculerStatsLocales();
    },

    async removeVoiture(id) {
      try {
        await axios.delete(`/api/vehicules/${id}`);
        this.voitures = this.voitures.filter((v) => v.id !== id);
        localStorage.setItem("voitures", JSON.stringify(this.voitures));
        this.calculerStatsLocales();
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
      state.voitures.filter((v) => v.disponible === true),
    voituresEnLocation: (state) =>
      state.voitures.filter((v) => ["enLocation", "rented", "louee", "loué"].includes(v.status || v.statut)),
    voituresReservees: (state) =>
      state.voitures.filter((v) => ["reserve", "reserved", "reservee", "réservée"].includes(v.status || v.statut)),
  },
});
