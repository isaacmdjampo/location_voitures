<template>
  <div class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">Réserver : {{ vehiculeName }}</h1>

    <p class="text-sm text-gray-600 mb-4">
      Remarque : le paiement s'effectue en personne lors de la prise en charge
      du véhicule.
    </p>

    <!-- Récapitulatif avant le formulaire -->
    <div class="bg-white p-4 rounded shadow-sm mb-4 flex gap-4 items-start">
      <img
        v-if="vehicule && vehicule.image"
        :src="vehicule.image"
        :alt="vehicule.nom"
        class="w-28 h-20 object-cover rounded"
      />
      <div>
        <h3 class="font-semibold">{{ vehiculeName }}</h3>
        <p class="text-sm text-gray-600">
          {{ selectedVehicule ? selectedVehicule.description : "" }}
        </p>
        <p class="text-sm text-gray-700 mt-2">
          <strong>Prix / jour :</strong>
          {{ totals.daily.toLocaleString("fr-FR") }} €
        </p>
        <div class="text-sm text-gray-600">
          <div>
            Hebdo : {{ totals.weeklyNormal.toLocaleString("fr-FR") }} € — réduit
            : {{ totals.weeklyDiscounted.toLocaleString("fr-FR") }} €
          </div>
          <div>
            Mensuel : {{ totals.monthlyNormal.toLocaleString("fr-FR") }} € —
            réduit : {{ totals.monthlyDiscounted.toLocaleString("fr-FR") }} €
          </div>
        </div>

        <div
          v-if="summaryLines.length"
          class="mt-3 text-sm text-gray-700 border-t border-gray-100 pt-3 space-y-1"
        >
          <p class="font-semibold text-gray-800">Résumé</p>
          <ul class="list-disc pl-4 space-y-1">
            <li v-for="line in summaryLines" :key="line">{{ line }}</li>
          </ul>
        </div>

        <div class="mt-3 space-y-2">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <label class="block text-sm text-gray-700">
              Durée (jours)
              <input
                type="number"
                min="1"
                max="6"
                v-model.number="durationDays"
                class="w-full border p-1 rounded mt-1"
                @input="resetOtherDurations('day')"
              />
            </label>

            <label class="block text-sm text-gray-700">
              Durée hebdomadaire
              <select
                v-model.number="durationWeeks"
                class="w-full border p-1 rounded mt-1"
                @change="resetOtherDurations('week')"
              >
                <option :value="null">Choisir…</option>
                <option v-for="week in 12" :key="week" :value="week">
                  {{ week }} semaine{{ week > 1 ? "s" : "" }}
                </option>
              </select>
            </label>

            <label class="block text-sm text-gray-700">
              Durée mensuelle
              <select
                v-model.number="durationMonths"
                class="w-full border p-1 rounded mt-1"
                @change="resetOtherDurations('month')"
              >
                <option :value="null">Choisir…</option>
                <option v-for="month in 12" :key="month" :value="month">
                  {{ month }} mois
                </option>
              </select>
            </label>
          </div>

          <div class="text-sm text-gray-800">
            <strong>Total estimé :</strong> {{ totalForDuration }}
          </div>
        </div>

        <div class="mt-2" v-if="selectedVehicule && selectedVehicule.id">
          <button
            @click="
              $router.push({
                name: 'DetailVehicule',
                params: { id: selectedVehicule.id },
              })
            "
            class="louer text-sm underline"
          >
            Retour au détail
          </button>
        </div>
      </div>
    </div>

    <form
      v-if="!submitted"
      @submit.prevent="submitReservation"
      class="bg-white p-6 rounded shadow-md space-y-4"
    >
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium mb-1">Nom complet</label>
          <input
            v-model="form.nom"
            required
            class="w-full border p-2 rounded"
          />
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Email</label>
          <input
            v-model="form.email"
            type="email"
            required
            class="w-full border p-2 rounded"
          />
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Téléphone</label>
          <input
            v-model="form.telephone"
            required
            class="w-full border p-2 rounded"
          />
        </div>
        <div>
          <label class="block text-sm font-medium mb-1"
            >Lieu de prise en charge</label
          >
          <input
            v-model="form.lieu"
            required
            class="w-full border p-2 rounded"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium mb-1">Date de début</label>
          <input
            v-model="form.debut"
            type="date"
            required
            class="w-full border p-2 rounded"
          />
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Date de fin</label>
          <input
            v-model="form.fin"
            type="date"
            required
            class="w-full border p-2 rounded"
          />
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium mb-1"
          >Commentaires / demandes spéciales</label
        >
        <textarea
          v-model="form.message"
          rows="4"
          class="w-full border p-2 rounded"
        ></textarea>
      </div>

      <div class="flex gap-3">
        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">
          Envoyer la réservation
        </button>
        <button type="button" @click="$router.back()" class="louer">
          Annuler
        </button>
      </div>
    </form>

    <div v-else class="bg-green-50 border border-green-200 p-6 rounded">
      <h3 class="font-semibold text-green-800">Réservation prise en compte</h3>
      <p class="text-sm text-gray-700 mt-2">
        Merci — votre demande a été enregistrée. Vous recevrez un email de
        confirmation sous peu.
      </p>
      <div class="mt-4 flex gap-3">
        <button
          @click="$router.push({ name: 'Accueil' })"
          class="bg-blue-600 text-white px-4 py-2 rounded"
        >
          Retour à l'accueil
        </button>
        <button
          @click="
            $router.push({
              name: 'DetailVehicule',
              params: { id: vehicule.id },
            })
          "
          class="border border-blue-600 text-blue-600 px-4 py-2 rounded hover:bg-blue-600 hover:text-white transition"
        >
          Voir la fiche
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import vehiculesData from "../data/vehicules.js";
import reservationStore from "../magasins/useReservation.js";

export default {
  name: "Reservation",
  data() {
    return {
      vehicule: null,
      submitted: false,
      durationDays: 1,
      durationWeeks: null,
      durationMonths: null,
      form: {
        nom: "",
        email: "",
        telephone: "",
        lieu: "",
        debut: "",
        fin: "",
        message: "",
      },
    };
  },
  computed: {
    vehiculeName() {
      return this.vehicule
        ? `${this.vehicule.nom} (${this.vehicule.marque})`
        : "véhicule";
    },
    selected() {
      return reservationStore.state.selection;
    },
    selectedVehicule() {
      if (this.selected && this.selected.vehicule) {
        return this.selected.vehicule;
      }
      return this.vehicule;
    },
    selectedOptions() {
      return this.selected && this.selected.options
        ? this.selected.options
        : {};
    },
    totals() {
      return reservationStore.computeTotals(
        this.selectedVehicule || {},
        this.selectedOptions || {}
      );
    },
    totalForDuration() {
      if (this.durationMonths) {
        return (
          (this.totals.monthlyDiscounted * this.durationMonths).toLocaleString(
            "fr-FR"
          ) + " €"
        );
      }
      if (this.durationWeeks) {
        return (
          (this.totals.weeklyDiscounted * this.durationWeeks).toLocaleString(
            "fr-FR"
          ) + " €"
        );
      }
      const d = this.durationDays || 1;
      return (this.totals.daily * d).toLocaleString("fr-FR") + " €";
    },
    summaryLines() {
      if (!this.selectedVehicule) return [];
      const lines = [];
      const v = this.selectedVehicule;
      lines.push(`${v.marque} ${v.nom} — ${v.couleur || "Couleur standard"}`);
      if (v.sieges) lines.push(`${v.sieges} sièges (dont chauffeur)`);
      if (v.portes) lines.push(`${v.portes} portes`);
      if (v.carburant) lines.push(`Carburant : ${v.carburant}`);

      const optLabels = [];
      if (this.selectedOptions.gps) optLabels.push("GPS");
      if (this.selectedOptions.siegeEnfant) optLabels.push("Siège enfant");
      if (this.selectedOptions.climatisation) {
        optLabels.push("Climatisation renforcée");
      }
      if (this.selectedOptions.carburant) {
        optLabels.push(
          `Carburant sélectionné : ${this.selectedOptions.carburant}`
        );
      }
      if (this.selectedOptions.siegesSupplementaires) {
        optLabels.push(
          `${this.selectedOptions.siegesSupplementaires} siège(s) supplémentaire(s)`
        );
      }

      if (optLabels.length) {
        lines.push(`Options : ${optLabels.join(", ")}`);
      }

      return lines;
    },
  },
  methods: {
    resetOtherDurations(mode) {
      if (mode === "day") {
        this.durationWeeks = null;
        this.durationMonths = null;
      } else if (mode === "week") {
        this.durationDays = 1;
        this.durationMonths = null;
      } else if (mode === "month") {
        this.durationDays = 1;
        this.durationWeeks = null;
      }
    },
    submitReservation() {
      // Simuler enregistrement et afficher message de confirmation
      this.submitted = true;
      // normalement ici on enverrait les données au serveur
      reservationStore.clearSelection();
    },
  },
  created() {
    const id = this.$route.params.id;
    this.vehicule = vehiculesData.find((v) => v.id === parseInt(id));
    // If there's a stored selection, prefer it
    if (
      reservationStore.state.selection &&
      reservationStore.state.selection.duration
    ) {
      this.durationDays = reservationStore.state.selection.duration;
    }
  },
};
</script>

<style scoped></style>
