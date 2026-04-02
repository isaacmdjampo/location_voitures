<!-- frontend/src/admin/AdminCarDetails.vue -->
<template>
  <div class="p-6 max-w-5xl mx-auto">
    <button @click="goBack" class="text-sm text-blue-600 mb-4">← Retour</button>

    <div v-if="voiture" class="bg-white p-4 rounded shadow">
      <div class="flex gap-6">
        <img
          :src="voiture.images?.[0] || placeholder"
          class="w-48 h-36 object-cover rounded"
        />
        <div>
          <h2 class="text-xl font-semibold">
            {{ voiture.nom }} — {{ voiture.marque }}
          </h2>
          <p class="text-sm text-gray-600">{{ voiture.description }}</p>
          <div class="mt-3 space-y-1 text-sm">
            <div>Carburant: {{ voiture.carburant }}</div>
            <div>Portes: {{ voiture.portes }}</div>
            <div>Places: {{ voiture.places }}</div>
            <div>GPS: {{ voiture.gps ? "Oui" : "Non" }}</div>
            <div>
              Climatisation: {{ voiture.climatisation ? "Oui" : "Non" }}
            </div>
            <div>
              Disponibilité:
              <strong>{{
                voiture.disponible ? "Disponible" : "Indisponible"
              }}</strong>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-6">
        <h3 class="font-semibold mb-2">Personnes liées</h3>
        <div v-if="liens.length">
          <div
            v-for="l in liens"
            :key="l.id"
            class="p-3 border rounded mb-2 flex justify-between items-center"
          >
            <div>
              <div>
                <strong>{{ l.client_nom }}</strong>
              </div>
              <div class="text-xs text-gray-500">
                {{ l.client_email }} • {{ l.client_tel }}
              </div>
              <div class="text-xs text-gray-500">
                {{ l.date_debut }} → {{ l.date_fin }}
              </div>
            </div>
            <div>
              <span class="text-sm px-2 py-1 rounded bg-gray-100">{{
                l.type
              }}</span>
            </div>
          </div>
        </div>
        <div v-else class="text-gray-500">
          Aucune réservation/location pour cette voiture.
        </div>
      </div>
    </div>

    <div v-else class="text-center py-8">Chargement...</div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";

const route = useRoute();
const router = useRouter();
const id = route.params.id;
const voiture = ref(null);
const liens = ref([]);
const placeholder = "/assets/placeholder-car.png";

onMounted(async () => {
  try {
    const res = await axios.get(`/api/vehicules/${id}`);
    voiture.value = res.data;
    // récupérer réservations/locations pour cette voiture
    const r = await axios.get(`/api/vehicules/${id}/liens`); // endpoint à créer côté backend
    liens.value = r.data;
  } catch (e) {
    console.error(e);
  }
});

function goBack() {
  router.back();
}
</script>

<style scoped></style>
