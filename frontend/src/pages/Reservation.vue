<template>
  <div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 border-b border-blue-100 pb-6">
      <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-brand-600">Étape 02 · Réservation</p>
      <h1 class="mt-3 text-4xl font-black tracking-tight text-brand-900 sm:text-5xl">Réserver : {{ vehiculeName }}</h1>
      <p class="mt-3 text-sm text-blue-700">Complétez vos informations. Le paiement s'effectue en personne lors de la prise en charge.</p>
    </div>

    <!-- Récapitulatif avant le formulaire -->
    <div class="mb-6 grid gap-6 rounded-2xl border border-blue-100 bg-white p-5 shadow-lg shadow-blue-100 sm:p-7 lg:grid-cols-[1fr_1.4fr]">
      <img
        v-if="vehicule && vehicule.image"
        :src="vehicule.image"
        :alt="vehicule.nom"
        class="h-52 w-full cursor-pointer rounded-xl object-cover transition hover:opacity-90"
        @click="$router.push({ name: 'DetailVehicule', params: { id: selectedVehicule.id } })"
      />
      <div>
        <h3 class="cursor-pointer text-2xl font-black text-brand-900 hover:text-brand-600" @click="$router.push({ name: 'DetailVehicule', params: { id: selectedVehicule.id } })">{{ vehiculeName }}</h3>
        <p class="mt-2 text-sm leading-6 text-blue-700">
          {{ selectedVehicule ? selectedVehicule.description : "" }}
        </p>
        <p class="mt-4 text-sm text-brand-900">
          <strong>Prix / jour :</strong>
          {{ totals.daily.toLocaleString("fr-FR") }} FCFA
        </p>
        <div class="mt-2 space-y-1 text-sm text-blue-700">
          <div>
            Hebdo : {{ totals.weeklyNormal.toLocaleString("fr-FR") }} FCFA — réduit
            : {{ totals.weeklyDiscounted.toLocaleString("fr-FR") }} FCFA
          </div>
          <div>
            Mensuel : {{ totals.monthlyNormal.toLocaleString("fr-FR") }} FCFA —
            réduit : {{ totals.monthlyDiscounted.toLocaleString("fr-FR") }} FCFA
          </div>
        </div>

        <div
          v-if="summaryLines.length"
          class="mt-4 space-y-1 border-t border-blue-100 pt-4 text-sm text-blue-800"
        >
          <p class="font-extrabold text-brand-900">Résumé du véhicule</p>
          <ul class="list-disc pl-4 space-y-1">
            <li v-for="line in summaryLines" :key="line">{{ line }}</li>
          </ul>
        </div>

        <div class="mt-5 space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <label class="grid gap-2 text-sm font-bold text-brand-900">
              Durée (jours)
              <input
                type="number"
                min="1"
                max="6"
                v-model.number="durationDays"
                class="min-h-11 w-full rounded-lg border border-blue-200 px-3 text-sm font-normal focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
                @input="resetOtherDurations('day')"
              />
            </label>

            <label class="grid gap-2 text-sm font-bold text-brand-900">
              Durée hebdomadaire
              <select
                v-model.number="durationWeeks"
                class="min-h-11 w-full rounded-lg border border-blue-200 bg-white px-3 text-sm font-normal focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
                @change="resetOtherDurations('week')"
              >
                <option :value="null">Choisir…</option>
                <option v-for="week in 12" :key="week" :value="week">
                  {{ week }} semaine{{ week > 1 ? "s" : "" }}
                </option>
              </select>
            </label>

            <label class="grid gap-2 text-sm font-bold text-brand-900">
              Durée mensuelle
              <select
                v-model.number="durationMonths"
                class="min-h-11 w-full rounded-lg border border-blue-200 bg-white px-3 text-sm font-normal focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
                @change="resetOtherDurations('month')"
              >
                <option :value="null">Choisir…</option>
                <option v-for="month in 12" :key="month" :value="month">
                  {{ month }} mois
                </option>
              </select>
            </label>
          </div>

          <div class="rounded-lg bg-brand-50 p-4 text-sm text-brand-900">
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
            class="min-h-10 rounded-lg border border-brand-600 bg-white px-4 text-sm font-bold text-brand-700 hover:bg-brand-50"
          >
            Retour au détail
          </button>
        </div>
      </div>
    </div>

    <form
      v-if="!submitted"
      @submit.prevent="submitReservation"
      class="space-y-5 rounded-2xl border border-blue-100 bg-white p-5 shadow-lg shadow-blue-100 sm:p-7"
    >
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="mb-1 block text-sm font-bold text-brand-900">Nom complet</label>
          <input
            v-model="form.nom"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
        <div>
            <label class="mb-1 block text-sm font-bold text-brand-900">Email</label>
          <input
            v-model="form.email"
            type="email"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
        <div>
            <label class="mb-1 block text-sm font-bold text-brand-900">Téléphone</label>
          <input
            v-model="form.telephone"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
        <div>
            <label class="mb-1 block text-sm font-bold text-brand-900"
            >Lieu de prise en charge</label
          >
          <input
            v-model="form.lieu"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="mb-1 block text-sm font-bold text-brand-900">Date de début</label>
          <input
            v-model="form.debut"
            type="date"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
        <div>
          <label class="mb-1 block text-sm font-bold text-brand-900">Date de fin</label>
          <input
            v-model="form.fin"
            type="date"
            required
            class="min-h-12 w-full rounded-lg border border-blue-200 px-4 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>
      </div>

      <div>
        <label class="mb-1 block text-sm font-bold text-brand-900"
          >Commentaires / demandes spéciales</label
        >
        <textarea
          v-model="form.message"
          rows="4"
          class="w-full rounded-lg border border-blue-200 px-4 py-3 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
        ></textarea>
      </div>

      <div class="flex flex-col gap-3 sm:flex-row">
        <button type="submit" class="min-h-12 rounded-lg bg-brand-600 px-5 text-sm font-extrabold text-white shadow-lg shadow-blue-200 hover:bg-brand-700">
          Envoyer la réservation
        </button>
        <button type="button" @click="$router.back()" class="min-h-12 rounded-lg border border-brand-600 bg-white px-5 text-sm font-extrabold text-brand-700 hover:bg-brand-50">
          Annuler
        </button>
      </div>
    </form>

    <div v-else class="rounded-2xl border border-blue-200 bg-brand-50 p-7 shadow-lg shadow-blue-100">
      <h3 class="text-2xl font-black text-brand-900">Réservation prise en compte</h3>
      <p class="mt-3 text-sm leading-6 text-blue-800">
        Merci — votre demande a été enregistrée. Vous recevrez un email de
        confirmation sous peu.
      </p>
      <div class="mt-6 flex flex-col gap-3 sm:flex-row">
        <button
          @click="$router.push({ name: 'Accueil' })"
          class="min-h-12 rounded-lg bg-brand-600 px-5 text-sm font-extrabold text-white hover:bg-brand-700"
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
          class="min-h-12 rounded-lg border border-brand-600 bg-white px-5 text-sm font-extrabold text-brand-700 hover:bg-brand-50"
        >
          Voir la fiche
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import { catalogue } from "../api/catalogue";

// Provisoire (Jour 3) : la fiche vient de l'API, adaptée au format attendu par cette page.
// Cette page sera remplacée par le tunnel de réservation au Jour 6.
async function chargerVehicule(id) {
  const { data: v } = await catalogue.fiche(id);
  return { ...v, prix: v.prix_jour, image: v.photo, sieges: v.places, disponibilite: v.disponible, type: v.categorie?.nom };
}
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
          ) + " FCFA"
        );
      }
      if (this.durationWeeks) {
        return (
          (this.totals.weeklyDiscounted * this.durationWeeks).toLocaleString(
            "fr-FR"
          ) + " FCFA"
        );
      }
      const d = this.durationDays || 1;
      return (this.totals.daily * d).toLocaleString("fr-FR") + " FCFA";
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
    const { lieu, debut, fin } = this.$route.query;
    if (typeof lieu === "string") this.form.lieu = lieu;
    if (typeof debut === "string") this.form.debut = debut;
    if (typeof fin === "string") this.form.fin = fin;

    const id = this.$route.params.id;
    chargerVehicule(id)
      .then((v) => { this.vehicule = v; })
      .catch(() => this.$router.replace({ name: "PageVehicules" }));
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
