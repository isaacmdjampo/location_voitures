<template>
  <div class="max-w-6xl mx-auto py-8 px-4 bg-blue-50">
    <!-- Recherche + Filtre -->
    <div class="bg-white shadow-sm rounded-lg p-4 mb-6 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <input
          v-model="searchTerm"
          type="text"
          placeholder="Rechercher une voiture..."
          class="w-full sm:w-1/2 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all duration-300"
        />

        <select
          v-model="selectedType"
          class="w-full sm:w-1/4 px-4 py-2 border rounded-lg"
        >
          <option value="">Tous les types</option>
          <option v-for="type in uniqueTypes" :key="type" :value="type">
            {{ type }}
          </option>
        </select>
      </div>

      <div
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm text-gray-600"
      >
        <label class="flex flex-col">
          <span class="font-medium mb-1">Couleur</span>
          <select v-model="filters.couleur" class="border rounded px-3 py-2">
            <option value="">Toutes</option>
            <option v-for="color in uniqueColors" :key="color" :value="color">
              {{ color }}
            </option>
          </select>
        </label>

        <label class="flex flex-col">
          <span class="font-medium mb-1">Carburant</span>
          <select v-model="filters.carburant" class="border rounded px-3 py-2">
            <option value="">Tous</option>
            <option v-for="carb in uniqueFuels" :key="carb" :value="carb">
              {{ carb }}
            </option>
          </select>
        </label>

        <label class="flex flex-col">
          <span class="font-medium mb-1">Portes minimum</span>
          <input
            type="number"
            min="2"
            v-model.number="filters.portes"
            class="border rounded px-3 py-2"
          />
        </label>

        <label class="flex flex-col">
          <span class="font-medium mb-1">Sièges minimum</span>
          <input
            type="number"
            min="2"
            v-model.number="filters.sieges"
            class="border rounded px-3 py-2"
          />
        </label>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="filters.clim" />
          Climatisation
        </label>
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="filters.siegeEnfant" />
          Siège enfant disponible
        </label>
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="filters.disponible" />
          Uniquement disponibles
        </label>
        <button
          class="text-white text-sm underline justify-self-end "
          @click="resetFilters"
        >
          Réinitialiser
        </button>
      </div>
    </div>

    <!-- Affichage des véhicules -->
    <div>
      <transition-group
        v-if="filteredVehicules.length"
        name="list"
        tag="div"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6 place-items-center"
      >
        <VehicleCard
          v-for="vehicule in filteredVehicules"
          :key="vehicule.id"
          :vehicule="vehicule"
          :highlightUnavailable="filters.disponible"
          @reserve="onReserve"
          @rent="onRent"
          @openDetails="goToDetail"
        />
      </transition-group>

      <div
        v-else
        class="bg-white rounded-lg shadow p-10 text-center text-gray-600"
      >
        Aucune voiture ne correspond à vos critères.
      </div>
    </div>
  </div>
</template>

<script>
import vehiculesData from "../data/vehicules.js";
import VehicleCard from "../components/VehicleCard.vue";

export default {
  name: "PageVehicule",
  components: { VehicleCard },

  data() {
    return {
      searchTerm: "",
      selectedType: "",
      vehicules: vehiculesData,
      filters: {
        couleur: "",
        carburant: "",
        portes: null,
        sieges: null,
        clim: false,
        siegeEnfant: false,
        disponible: false,
      },
    };
  },

  computed: {
    uniqueTypes() {
      return [...new Set(this.vehicules.map((v) => v.type))];
    },
    uniqueColors() {
      return [...new Set(this.vehicules.map((v) => v.couleur).filter(Boolean))];
    },
    uniqueFuels() {
      return [
        ...new Set(this.vehicules.map((v) => v.carburant).filter(Boolean)),
      ];
    },

    filteredVehicules() {
      const term = this.searchTerm.toLowerCase().trim();
      return this.vehicules.filter((v) => {
        const matchesSearch =
          v.nom.toLowerCase().includes(term) ||
          v.marque.toLowerCase().includes(term);

        const matchesType = this.selectedType
          ? v.type === this.selectedType
          : true;

        const matchesColor = this.filters.couleur
          ? v.couleur === this.filters.couleur
          : true;
        const matchesFuel = this.filters.carburant
          ? (v.carburant || "").toLowerCase() ===
            this.filters.carburant.toLowerCase()
          : true;
        const matchesDoors =
          this.filters.portes != null ? v.portes >= this.filters.portes : true;
        const matchesSeats =
          this.filters.sieges != null ? v.sieges >= this.filters.sieges : true;
        const matchesClim = this.filters.clim ? !!v.clim : true;
        const matchesSeatChild = this.filters.siegeEnfant
          ? !!v.siegeEnfant
          : true;
        const matchesAvailability = this.filters.disponible
          ? v.disponibilite === true
          : true;

        return (
          matchesSearch &&
          matchesType &&
          matchesColor &&
          matchesFuel &&
          matchesDoors &&
          matchesSeats &&
          matchesClim &&
          matchesSeatChild &&
          matchesAvailability
        );
      });
    },
  },

  methods: {
    resetFilters() {
      this.filters = {
        couleur: "",
        carburant: "",
        portes: null,
        sieges: null,
        clim: false,
        siegeEnfant: false,
        disponible: false,
      };
    },
    onReserve(vehicule) {
      this.$router.push({ name: "Reservation", params: { id: vehicule.id } });
    },
    onRent(vehicule) {
      this.$router.push({ name: "Reservation", params: { id: vehicule.id } });
    },
    goToDetail(vehicule) {
      // Redirection vers la page de détail
      this.$router.push({
        name: "DetailVehicule",
        params: { id: vehicule.id },
      });
    },
  },
};
</script>

<style scoped>
.slide-enter-active,
.slide-leave-active {
  transition: all 0.3s ease;
}
.slide-enter-from,
.slide-leave-to {
  transform: translateY(-10px);
  opacity: 0;
}

.list-move,
.list-leave-active,
.list-enter-active {
  transition: all 0.5s ease;
}
.list-enter-from,
.list-leave-to {
  opacity: 0;
  transform: translateY(20px);
}
</style>
