<template>
  <div class="max-w-5xl mx-auto py-8 px-4 bg-gray-50">
    <button @click="$router.back()" class="mb-6 text-white hover:underline">
      ← Retour à la liste
    </button>

    <div v-if="!vehicule" class="text-center py-16">
      Chargement du véhicule…
    </div>

    <div v-else class="flex flex-col lg:flex-row gap-8">
      <!-- Image principale -->
      <div class="flex-1">
        <img
          :src="vehicule.image"
          :alt="vehicule.nom"
          class="w-full h-full object-cover rounded-lg shadow-md"
        />
      </div>

      <!-- Informations & options -->
      <div class="flex-1 bg-white p-6 rounded-lg shadow-md space-y-4">
        <h2 class="text-2xl font-bold">{{ vehicule.nom }}</h2>
        <p class="text-gray-600">
          {{ vehicule.serie }} - {{ vehicule.marque }}
        </p>

        <p class="text-gray-700">{{ vehicule.description }}</p>

        <ul class="text-gray-500 space-y-1">
          <li><strong>Année :</strong> {{ vehicule.annee }}</li>
          <li><strong>Carburant :</strong> {{ vehicule.carburant }}</li>
          <li><strong>Transmission :</strong> {{ vehicule.transmission }}</li>
          <li><strong>Nombre de sièges :</strong> {{ vehicule.sieges }}</li>
          <li v-if="vehicule.couleur">
            <strong>Couleur :</strong> {{ vehicule.couleur }}
          </li>
          <li v-if="consommationInfo">
            <strong>Consommation / Autonomie :</strong> {{ consommationInfo }}
          </li>
          <li v-if="vehicule.kilometrage">
            <strong>Kilométrage :</strong>
            {{ vehicule.kilometrage.toLocaleString() }} km
          </li>
          <li v-if="vehicule.coffre">
            <strong>Volume du coffre :</strong> {{ vehicule.coffre }} L
          </li>
          <li v-if="vehicule.puissance">
            <strong>Puissance :</strong> {{ vehicule.puissance }} ch
          </li>
          <li v-if="vehicule.prix">
            <strong>Prix :</strong> {{ vehicule.prix }} € / jour
          </li>
          <li>
            <strong>Disponibilité :</strong>
            <span
              :class="
                vehicule.disponibilite ? 'text-green-600' : 'text-red-600'
              "
              >{{ availabilityText }}</span
            >
          </li>
          <li v-if="vehicule.garantieMonths">
            <strong>Garantie :</strong> {{ garantieText }}
          </li>
        </ul>

        <!-- Prix -->
        <div class="text-xl font-semibold mt-4">
          Prix : <span class="text-green-600">{{ totalPrice }} € / jour</span>
          <div class="text-sm text-gray-500">
            Tarif ajusté selon vos options
          </div>
        </div>

        <!-- Options dynamiques -->
        <div class="space-y-3 mt-4">
          <h3 class="font-semibold text-lg">Personnalisation & options</h3>
          <p class="text-sm text-gray-500">
            Chaque option affiche son supplément par jour avant validation.
          </p>

          <label class="flex items-center gap-2">
            <input type="checkbox" v-model="extras.gps" />
            GPS (+5 €/jour)
          </label>

          <label class="flex items-center gap-2">
            <input type="checkbox" v-model="extras.siegeEnfant" />
            <span>Siège enfant / bébé</span>
            <span class="text-xs text-gray-500">( +3 €/jour )</span>
          </label>

          <label class="flex items-center gap-2">
            <input type="checkbox" v-model="extras.climatisation" />
            <span>Climatisation renforcée</span>
            <span class="text-xs text-gray-500">( +4 €/jour )</span>
          </label>

          <label class="flex items-center gap-2">
            Sièges supplémentaires :
            <input
              type="number"
              v-model.number="extras.siegesSupplementaires"
              min="0"
              max="5"
              class="w-20 border px-2 py-1 rounded"
            />
            (+3 € / siège / jour au-delà des {{ vehicule.sieges }} sièges)
          </label>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 text-sm">
            <label class="flex flex-col">
              <span class="font-medium mb-1">Couleur souhaitée</span>
              <select
                v-model="filters.couleur"
                class="border rounded px-2 py-1"
              >
                <option value="">Indifférent</option>
                <option
                  v-for="color in uniqueColors"
                  :key="color"
                  :value="color"
                >
                  {{ color }}
                </option>
              </select>
            </label>
            <!-- 
            <label class="flex flex-col">
              <span class="font-medium mb-1">Portes minimum</span>
              <input
                type="number"
                min="2"
                v-model.number="filters.portes"
                class="border rounded px-2 py-1"
              />
            </label>

            <label class="flex flex-col">
              <span class="font-medium mb-1">Sièges minimum</span>
              <input
                type="number"
                min="2"
                v-model.number="filters.sieges"
                class="border rounded px-2 py-1"
              />
            </label>

            <label class="flex items-center gap-2 mt-2 md:mt-0">
              <input type="checkbox" v-model="filters.clim" />
              Climatisation requise
            </label>

            <label class="flex items-center gap-2">
              <input type="checkbox" v-model="filters.siegeEnfant" />
              Siège enfant requis
            </label> -->

            <label class="flex items-center gap-2">
              <input type="checkbox" v-model="filters.disponible" />
              Uniquement disponibles
            </label>
          </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-3">
          <button
            @click="reserver"
            class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 transition"
          >
            Réserver
          </button>

          <button @click="louer" class="louer">Louer</button>
        </div>
      </div>
    </div>
  </div>

  <section class="max-w-5xl mx-auto mt-10 px-4">
    <div v-if="similarSameModel.length" class="mb-10">
      <h3 class="text-xl font-semibold mb-3">
        Variantes disponibles pour {{ vehicule.nom }}
      </h3>
      <p class="text-sm text-gray-600 mb-4">
        “Voitures similaires” — mêmes caractéristiques mais couleurs/options
        différentes.
      </p>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <VehicleCard
          v-for="car in similarSameModel"
          :key="car.id"
          :vehicule="car"
          @openDetails="goToDetail"
          @reserve="quickReserve"
          @rent="quickRent"
        />
      </div>
    </div>

    <div v-if="similarByCriteria.length">
      <h3 class="text-xl font-semibold mb-3">Autres véhicules compatibles</h3>
      <p class="text-sm text-gray-600 mb-4">
        Même configuration (couleur, sièges, carburant, etc.)
      </p>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <VehicleCard
          v-for="car in similarByCriteria"
          :key="car.id"
          :vehicule="car"
          @openDetails="goToDetail"
          @reserve="quickReserve"
          @rent="quickRent"
        />
      </div>
    </div>
  </section>
</template>

<script>
import vehiculesData from "../data/vehicules.js";
import reservationStore from "../magasins/useReservation.js";
import VehicleCard from "../components/VehicleCard.vue";

export default {
  name: "DetailVehicule",
  components: { VehicleCard },
  data() {
    return {
      vehicule: null,
      extras: {
        gps: false,
        siegeEnfant: false,
        climatisation: false,
        siegesSupplementaires: 0,
      },
      filters: {
        couleur: "",
        portes: null,
        sieges: null,
        clim: false,
        siegeEnfant: false,
        disponible: false,
      },
    };
  },
  computed: {
    totalPrice() {
      if (!this.vehicule) return 0;
      return reservationStore.computeBasePrice(this.vehicule, this.extras);
    },
    availabilityText() {
      if (!this.vehicule) return "—";
      return this.vehicule.disponibilite ? "Disponible" : "Indisponible";
    },
    garantieText() {
      if (!this.vehicule || !this.vehicule.garantieMonths) return "—";
      const m = this.vehicule.garantieMonths;
      if (m >= 12) {
        const years = Math.floor(m / 12);
        const months = m % 12;
        return months > 0 ? `${years} an(s) ${months} mois` : `${years} an(s)`;
      }
      return `${m} mois`;
    },
    consommationInfo() {
      if (!this.vehicule) return "—";
      if (
        this.vehicule.carburant &&
        this.vehicule.carburant.toLowerCase().includes("élect")
      ) {
        return this.vehicule.autonomie
          ? `${this.vehicule.autonomie} km (électrique)`
          : "Électrique";
      }
      return this.vehicule.consommation || "—";
    },
    uniqueColors() {
      return [...new Set(vehiculesData.map((v) => v.couleur).filter(Boolean))];
    },
    similarSameModel() {
      if (!this.vehicule) return [];
      return vehiculesData.filter((v) => {
        if (v.id === this.vehicule.id) return false;
        const sameModel =
          v.marque === this.vehicule.marque && v.nom === this.vehicule.nom;
        if (!sameModel) return false;
        return this.matchesFilters(v);
      });
    },
    similarByCriteria() {
      if (!this.vehicule) return [];
      return vehiculesData.filter((v) => {
        if (v.id === this.vehicule.id) return false;
        const sameFuel =
          !this.filters.carburant ||
          (v.carburant || "").toLowerCase() ===
            this.filters.carburant?.toLowerCase();
        return sameFuel && this.matchesFilters(v);
      });
    },
  },
  methods: {
    reserver() {
      // Persist current selection then route to reservation
      if (this.vehicule && this.vehicule.id) {
        const options = {
          ...this.extras,
          couleur: this.vehicule.couleur,
          portes: this.vehicule.portes,
        };
        reservationStore.setSelection({
          vehicule: this.vehicule,
          options,
          duration: 1,
          totals: reservationStore.computeTotals(this.vehicule, options),
        });
        this.$router.push({
          name: "Reservation",
          params: { id: this.vehicule.id },
        });
      }
    },
    louer() {
      if (this.vehicule && this.vehicule.id) {
        const options = {
          ...this.extras,
          couleur: this.vehicule.couleur,
          portes: this.vehicule.portes,
        };
        reservationStore.setSelection({
          vehicule: this.vehicule,
          options,
          duration: 1,
          totals: reservationStore.computeTotals(this.vehicule, options),
        });
        this.$router.push({ name: "Louer", params: { id: this.vehicule.id } });
      }
    },
    matchesFilters(vehicle) {
      const f = this.filters;
      if (f.couleur && vehicle.couleur !== f.couleur) return false;
      if (f.portes != null && vehicle.portes < f.portes) return false;
      if (f.sieges != null && vehicle.sieges < f.sieges) return false;
      if (f.clim && !vehicle.clim) return false;
      if (f.siegeEnfant && !vehicle.siegeEnfant) return false;
      if (f.disponible && !vehicle.disponibilite) return false;
      return true;
    },
    goToDetail(car) {
      this.$router.push({ name: "DetailVehicule", params: { id: car.id } });
    },
    quickReserve(car) {
      this.$router.push({ name: "Reservation", params: { id: car.id } });
    },
    quickRent(car) {
      this.$router.push({ name: "Louer", params: { id: car.id } });
    },
  },
  created() {
    const id = this.$route.params.id;
    this.vehicule = vehiculesData.find((v) => v.id === parseInt(id));
    if (!this.vehicule) {
      // route list name is PageVehicules (defined in router)
      this.$router.push({ name: "PageVehicules" });
    }
  },
};
</script>

<style scoped></style>
