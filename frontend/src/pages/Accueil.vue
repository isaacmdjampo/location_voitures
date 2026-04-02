<template>
  <!-- Héros avec image de fond et superposition de recherche -->
  <section
    class="relative h-[60vh] md:h-[70vh] bg-cover bg-center flex items-center -mx-6"
    :style="{ backgroundImage: `url(${heroImage})` }"
  >
    <div class="absolute inset-0 bg-black/50"></div>

    <div class="relative z-10 container mx-auto px-6 text-center">
      <h1 class="text-4xl md:text-5xl font-bold text-white mb-6">
        Trouvez la voiture idéale pour votre séjour
      </h1>

      <!-- Carte de recherche avec cinq sélecteurs -->
      <form
        class="bg-white bg-opacity-90 rounded-lg p-4 md:p-6 max-w-6xl w-full mx-auto shadow-lg"
        @submit.prevent="onSearch"
      >
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3 items-center">
          <div>
            <label class="sr-only">Marque</label>
            <select v-model="filters.marque" class="w-full p-2 border rounded">
              <option value="">Marque</option>
              <option v-for="m in marques" :key="m" :value="m">{{ m }}</option>
            </select>
          </div>

          <div>
            <label class="sr-only">Modèle</label>
            <select
              v-model="filters.modele"
              class="w-full p-2 border rounded min-w-0"
            >
              <option value="">Modèle</option>
              <option v-for="mo in modeles" :key="mo" :value="mo">
                {{ mo }}
              </option>
            </select>
          </div>

          <!-- Prix dynamiques : vide tant que marque+modèle non sélectionnés -->
          <div>
            <label class="sr-only">Prix journalier</label>
            <div
              class="w-full p-2 border rounded bg-white min-h-11 flex items-center"
            >
              <div class="w-full text-center">
                <template v-if="priceResults.daily">
                  <div class="text-sm text-gray-700">
                    {{ priceResults.daily }}
                  </div>
                  <div class="text-xs text-gray-500">Journalier</div>
                </template>
                <template v-else>
                  <div class="text-sm text-gray-500">Journalier</div>
                </template>
              </div>
            </div>
          </div>

          <div>
            <label class="sr-only">Prix hebdomadaire</label>
            <div
              class="w-full p-2 border rounded bg-white min-h-11 flex items-center"
            >
              <div class="w-full text-center">
                <template v-if="priceResults.weekly">
                  <div class="text-sm text-gray-700">
                    {{ priceResults.weekly }}
                  </div>
                  <div class="text-xs text-gray-500">Hebdomadaire</div>
                </template>
                <template v-else>
                  <div class="text-sm text-gray-500">Hebdomadaire</div>
                </template>
              </div>
            </div>
          </div>

          <div>
            <label class="sr-only">Prix mensuel</label>
            <div
              class="w-full p-2 border rounded bg-white min-h-11 flex items-center"
            >
              <div class="w-full text-center">
                <template v-if="priceResults.monthly">
                  <div class="text-sm text-gray-700">
                    {{ priceResults.monthly }}
                  </div>
                  <div class="text-xs text-gray-500">Mensuel</div>
                </template>
                <template v-else>
                  <div class="text-sm text-gray-500">Mensuel</div>
                </template>
              </div>
            </div>
          </div>

          <div class="flex items-center">
            <button class="reserver w-full">Rechercher</button>
          </div>
        </div>
      </form>
    </div>
  </section>

  <!-- Reste de la page : véhicules en vedette, témoignages, services -->
  <section class="py-12 bg-white">
    <h2 class="text-3xl font-bold text-center mb-8 text-blue-700">
      Véhicules en vedette
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 px-6">
      <VehicleCard
        v-for="vehicule in featuredVehicules"
        :key="vehicule.id"
        :vehicule="vehicule"
        :compact="true"
        @reserve="
          () =>
            $router.push({ name: 'Reservation', params: { id: vehicule.id } })
        "
        @rent="
          () =>
            $router.push({ name: 'Reservation', params: { id: vehicule.id } })
        "
        @openDetails="
          (v) => $router.push({ name: 'DetailVehicule', params: { id: v.id } })
        "
      />
    </div>

    <div class="mt-8 flex justify-center">
      <button
        class="lien-voir-plus mx-auto"
        @click="$router.push('/vehicules')"
      >
        Voir plus
      </button>
    </div>
  </section>

  <!-- Testimonials -->
  <section class="py-12 bg-blue-100">
    <h2 class="text-3xl font-bold text-center mb-8 text-blue-900">
      Témoignages
    </h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8 px-6">
      <div
        v-for="(temoignage, index) in temoignages"
        :key="index"
        class="bg-white p-6 rounded-lg shadow-md text-center"
      >
        <img
          :src="temoignage.photo"
          :alt="temoignage.nom"
          class="w-24 h-24 rounded-full mx-auto mb-4 object-cover"
        />
        <h3 class="font-semibold text-blue-800">{{ temoignage.nom }}</h3>
        <p class="text-blue-700 mt-2">{{ temoignage.message }}</p>
      </div>
    </div>
  </section>

  <!-- Services -->
  <section class="py-12 bg-white">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 px-6 text-center">
      <div class="bg-blue-50 p-6 rounded shadow-md">
        <h3 class="font-bold text-blue-900 mb-2">Voiture sécurisée</h3>
        <p class="text-blue-700">
          Nous garantissons des véhicules sûrs et entretenus.
        </p>
      </div>
      <div class="bg-blue-50 p-6 rounded shadow-md">
        <h3 class="font-bold text-blue-900 mb-2">Confort assuré</h3>
        <p class="text-blue-700">Voyagez dans le confort et la sérénité.</p>
      </div>
      <div class="bg-blue-50 p-6 rounded shadow-md">
        <h3 class="font-bold text-blue-900 mb-2">Prêt pour vous satisfaire</h3>
        <p class="text-blue-700">
          Notre équipe est à votre disposition pour vos besoins.
        </p>
      </div>
    </div>
  </section>
</template>

<script>
import vehiculesData from "../data/vehicules.js";
import VehicleCard from "../components/VehicleCard.vue";

export default {
  name: "Accueil",
  components: { VehicleCard },
  data() {
    return {
      heroImage: "https://source.unsplash.com/1600x900/?car,road",
      filters: {
        marque: "",
        modele: "",
        prixJournalier: "",
        prixHebdo: "",
        prixMensuel: "",
      },
      marques: ["Toyota", "Renault", "Peugeot", "Honda", "Ford", "Tesla"],
      modeles: ["Corolla", "Clio", "208", "Civic", "Focus", "Model 3"],
      prixJournalierOptions: [
        { value: "0-20000", label: "<= 20 000 F" },
        { value: "20000-40000", label: "20 000 - 40 000 F" },
        { value: "40000+", label: ">= 40 000 F" },
      ],
      prixHebdoOptions: [
        { value: "0-100000", label: "<= 100 000 F" },
        { value: "100000-200000", label: "100 000 - 200 000 F" },
        { value: "200000+", label: ">= 200 000 F" },
      ],
      prixMensuelOptions: [
        { value: "0-300000", label: "<= 300 000 F" },
        { value: "300000-600000", label: "300 000 - 600 000 F" },
        { value: "600000+", label: ">= 600 000 F" },
      ],
      // Charger les véhicules depuis le fichier de données centralisé
      vehicules: vehiculesData,
      temoignages: [
        {
          nom: "Jean Dupont",
          message: "Super service, voiture impeccable !",
          photo: "https://via.placeholder.com/100",
        },
        {
          nom: "Marie K.",
          message: "Expérience très agréable, je recommande.",
          photo: "https://via.placeholder.com/100",
        },
        {
          nom: "Ali B.",
          message: "Location facile et rapide.",
          photo: "https://via.placeholder.com/100",
        },
      ],
      searchError: "",
    };
  },
  computed: {
    featuredVehicules() {
      // Retourne seulement les 6 premiers véhicules pour la page d'accueil
      return this.vehicules.slice(0, 6);
    },
    matchedVehicle() {
      const marque = this.filters.marque;
      const modele = this.filters.modele;
      if (!marque || !modele) return null;
      return (
        this.vehicules.find((v) => {
          const nom = (v.nom || "").toLowerCase();
          const serie = (v.serie || "").toLowerCase();
          return (
            v.marque === marque &&
            (nom.includes(modele.toLowerCase()) ||
              serie.includes(modele.toLowerCase()))
          );
        }) || null
      );
    },
    priceResults() {
      const v = this.matchedVehicle;
      if (!v || v.prix == null) return { daily: "", weekly: "", monthly: "" };
      const daily = Number(v.prix);
      const weekly = Math.round(daily * 7);
      const monthly = Math.round(daily * 30);
      const fmt = (n) => n.toLocaleString("fr-FR") + " Fcfa";
      return { daily: fmt(daily), weekly: fmt(weekly), monthly: fmt(monthly) };
    },
  },
  methods: {
    onSearch() {
      // Clear previous message
      this.searchError = "";
      // Attempt to find matching vehicle
      const v = this.matchedVehicle;
      if (v) {
        // Navigate to detail page for the matched vehicle
        this.$router.push({ name: "DetailVehicule", params: { id: v.id } });
      } else {
        // Show inline message
        this.searchError = "AUCUNE VOITURE TROUVÉE";
      }
    },
  },
  watch: {
    "filters.marque"() {
      this.searchError = "";
    },
    "filters.modele"() {
      this.searchError = "";
    },
  },
  // Dans useReservation.js
  setSelection(selection) {
    state.selection = selection;
    localStorage.setItem("reservation_selection", JSON.stringify(selection));
  },

  loadSelection() {
    const saved = localStorage.getItem("reservation_selection");
    if (saved) {
      try {
        state.selection = JSON.parse(saved);
      } catch (e) {}
    }
  },
};
</script>

<style scoped>
/* Bouton Réserver */
.reserver {
  background-color: #1d4ed8; /* bg-blue-700 */
  color: #ffffff;
  border: 2px solid #1d4ed8;
  padding: 0.5rem 1rem;
  border-radius: 0.375rem;
  cursor: pointer;
  transition: all 0.3s ease;
}
.reserver:hover {
  background-color: #ffffff;
  color: #1d4ed8;
}

.louer {
  background-color: #ffffff;
  color: #1d4ed8;
  border: 2px solid #1d4ed8;
  padding: 0.5rem 1rem;
  border-radius: 0.375rem;
  cursor: pointer;
  transition: all 0.3s ease;
}
.louer:hover {
  background-color: #1d4ed8;
  color: #ffffff;
}

.lien-voir-plus {
  margin-top: 2rem;
  border: 2px solid #1d4ed8;
  background-color: #1e3a8a;
  color: white;
  padding: 0.75rem 1.5rem;
  border-radius: 0.5rem;
  text-align: center;
  cursor: pointer;
  font-weight: bold;
}
.lien-voir-plus:hover {
  background-color: white;
  color: #1e3a8a;
  border: 2px solid #1d4ed8;
}

/* Responsive tweaks for hero form */
@media (max-width: 767px) {
  form .grid {
    grid-template-columns: 1fr !important;
  }
}
</style>
