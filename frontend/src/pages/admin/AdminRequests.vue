<!-- frontend/src/admin/AdminRequests.vue -->
<template>
  <div class="p-6 max-w-6xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Demandes de réservation / location</h1>

    <div v-if="demandes.length === 0" class="text-gray-500">
      Aucune demande.
    </div>

    <div
      v-for="d in demandes"
      :key="d.id"
      class="bg-white p-4 rounded shadow mb-3"
    >
      <div class="flex justify-between items-start">
        <div>
          <div class="font-semibold">
            {{ d.client_nom }} — {{ d.voiture_nom }}
          </div>
          <div class="text-sm text-gray-500">
            {{ d.date_debut }} → {{ d.date_fin }}
          </div>
          <div class="text-sm mt-1">
            Prix estimé: <strong>{{ d.prix_total }}</strong>
          </div>
          <div class="text-sm text-gray-600 mt-2">{{ d.notes }}</div>
        </div>

        <div class="flex flex-col gap-2">
          <button
            @click="accepter(d.id)"
            class="bg-green-600 text-white px-3 py-1 rounded"
          >
            Accepter
          </button>
          <button
            @click="demanderMotif(d.id)"
            class="bg-red-600 text-white px-3 py-1 rounded"
          >
            Rejeter
          </button>
        </div>
      </div>
    </div>

    <!-- modal simple pour motif -->
    <div
      v-if="showMotif"
      class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center"
    >
      <div class="bg-white p-4 rounded w-96">
        <h3 class="font-semibold mb-2">Motif du rejet</h3>
        <textarea v-model="motif" class="w-full border p-2 rounded"></textarea>
        <div class="flex justify-end gap-2 mt-3">
          <button @click="showMotif = false" class="px-3 py-1 border rounded">
            Annuler
          </button>
          <button
            @click="rejeterConfirm"
            class="bg-red-600 text-white px-3 py-1 rounded"
          >
            Envoyer
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import axios from "axios";
import { useAdminStore } from "../../magasins/useAdminStore";

const store = useAdminStore();
const demandes = ref([]);
const showMotif = ref(false);
const motif = ref("");
const currentRejectId = ref(null);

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
