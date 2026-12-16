<!-- frontend/src/admin/AdminRequests.vue -->
<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <router-link to="/admin" class="mb-5 inline-flex min-h-10 items-center rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour au dashboard</router-link><p class="text-xs font-extrabold uppercase tracking-[0.16em] text-brand-600">Suivi client</p>
    <h1 class="mt-3 text-3xl font-black text-brand-900">Demandes clients</h1>
    <div class="mt-6 flex flex-wrap gap-2 rounded-2xl border border-blue-100 bg-white p-2 shadow-sm"><button v-for="tab in tabs" :key="tab.value" class="min-h-11 rounded-lg px-4 text-sm font-bold transition" :class="activeTab === tab.value ? 'bg-brand-600 text-white' : 'text-brand-700 hover:bg-brand-50'" @click="activeTab = tab.value">{{ tab.label }} <span class="ml-1 text-xs">{{ tab.count }}</span></button></div>

    <div v-if="demandes.length === 0" class="rounded-2xl border border-blue-100 bg-white p-10 text-center text-blue-700 shadow-sm">
      Aucune demande.
    </div>

    <div
      v-for="d in filteredDemandes"
      :key="d.id"
      class="mb-4 rounded-2xl border border-blue-100 bg-white p-5 shadow-lg shadow-blue-100"
    >
      <div class="flex justify-between items-start">
        <div>
          <div class="font-semibold text-brand-900">
            {{ d.client_nom }} — {{ d.voiture_nom }}
          </div>
          <div class="mt-1 text-xs font-bold uppercase tracking-wide text-brand-600">
            {{ d.type === 'location' ? 'Location' : 'Réservation' }} · {{ d.statut }}
          </div>
          <div class="mt-2 text-sm text-blue-700">
            {{ d.date_debut }} {{ d.heure_debut || '' }} → {{ d.date_fin }} {{ d.heure_fin || '' }}
          </div>
          <div class="mt-1 text-sm text-blue-800">
            Prix estimé: <strong>{{ d.prix_total }}</strong>
          </div>
          <div class="mt-2 text-xs text-blue-700">{{ d.client_email || 'Email non renseigné' }} · {{ d.client_tel || 'Téléphone non renseigné' }}</div>
          <div class="mt-2 text-sm text-blue-700">{{ d.notes }}</div>
        </div>

        <div class="flex flex-col gap-2">
          <button
            @click="accepter(d.id)"
            class="min-h-11 rounded-lg bg-brand-600 px-4 text-sm font-bold text-white hover:bg-brand-700"
          >
            Accepter
          </button>
          <button
            @click="demanderMotif(d.id)"
            class="min-h-11 rounded-lg border border-brand-600 bg-white px-4 text-sm font-bold text-brand-700 hover:bg-brand-50"
          >
            Rejeter
          </button>
        </div>
      </div>
    </div>

    <!-- modal simple pour motif -->
    <div
      v-if="showMotif"
      class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 px-4"
    >
      <div class="w-full max-w-md rounded-2xl border border-blue-100 bg-white p-6 shadow-2xl">
        <h3 class="font-semibold mb-2">Motif du rejet</h3>
        <textarea v-model="motif" class="mt-3 min-h-32 w-full rounded-lg border border-blue-200 p-3 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
        <div class="flex justify-end gap-2 mt-3">
          <button @click="showMotif = false" class="min-h-11 rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">
            Annuler
          </button>
          <button
            @click="rejeterConfirm"
            class="min-h-11 rounded-lg bg-brand-600 px-4 text-sm font-bold text-white hover:bg-brand-700"
          >
            Envoyer
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, onMounted } from "vue";
import axios from "axios";
import { useAdminStore } from "../../magasins/useAdminStore";

const store = useAdminStore();
const demandes = ref([]);
const showMotif = ref(false);
const motif = ref("");
const currentRejectId = ref(null);
const activeTab = ref("all");
const tabs = computed(() => [
  { label: "Toutes", value: "all", count: demandes.value.length },
  { label: "Réservations", value: "reservation", count: demandes.value.filter((d) => d.type === "reservation").length },
  { label: "Locations", value: "location", count: demandes.value.filter((d) => d.type === "location").length },
]);
const filteredDemandes = computed(() => activeTab.value === "all" ? demandes.value : demandes.value.filter((d) => d.type === activeTab.value));

onMounted(async () => {
  await store.fetchDemandes();
  demandes.value = store.demandes;
});

async function accepter(id) {
  try {
    await axios.post(`/api/reservations/${id}/accepter`);
    alert("Accepté");
    await store.fetchDemandes();
    demandes.value = store.demandes;
  } catch (e) {
    console.error(e);
    alert("Erreur");
  }
}

function demanderMotif(id) {
  currentRejectId.value = id;
  showMotif.value = true;
}

async function rejeterConfirm() {
  try {
    await axios.post(`/api/reservations/${currentRejectId.value}/rejeter`, {
      motif: motif.value,
    });
    showMotif.value = false;
    motif.value = "";
    await store.fetchDemandes();
    demandes.value = store.demandes;
    alert("Demande rejetée");
  } catch (e) {
    console.error(e);
    alert("Erreur rejet");
  }
}
</script>

<style scoped></style>
