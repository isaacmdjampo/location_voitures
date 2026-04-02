<!-- frontend/src/admin/AdminDashboard.vue -->
<template>
  <div class="p-6 max-w-6xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Tableau de bord Admin</h1>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div
        @click="goTo('AdminCars', { filter: 'all' })"
        class="p-4 bg-blue-50 rounded shadow cursor-pointer hover:shadow-md"
      >
        <div class="text-sm text-gray-500">Total voitures</div>
        <div class="text-2xl font-bold">{{ stats.totalVoitures }}</div>
      </div>

      <div
        @click="goTo('AdminCars', { filter: 'available' })"
        class="p-4 bg-blue-50 rounded shadow cursor-pointer hover:shadow-md"
      >
        <div class="text-sm text-gray-500">Disponibles</div>
        <div class="text-2xl font-bold">
          {{ stats.totalVoitures - stats.enLocation - stats.reserves }}
        </div>
      </div>

      <div
        @click="goTo('AdminCars', { filter: 'enLocation' })"
        class="p-4 bg-blue-50 rounded shadow cursor-pointer hover:shadow-md"
      >
        <div class="text-sm text-gray-500">En location</div>
        <div class="text-2xl font-bold">{{ stats.enLocation }}</div>
      </div>

      <div
        @click="goTo('AdminRequests')"
        class="p-4 bg-blue-50 rounded shadow cursor-pointer hover:shadow-md"
      >
        <div class="text-sm text-gray-500">Réservations en attente</div>
        <div class="text-2xl font-bold">{{ stats.reserves }}</div>
      </div>
    </div>

    <div class="mb-4 flex justify-end">
      <button
        @click="goTo('AdminAddCar')"
        class="px-4 py-2 bg-blue-600 text-white rounded shadow hover:bg-blue-700"
      >
        Ajouter une voiture
      </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="bg-blue-50 p-4 rounded shadow">
        <h2 class="font-semibold mb-3">Dernières voitures ajoutées</h2>
        <ul>
          <li
            v-for="v in latestVoitures"
            :key="v.id"
            class="py-2 border-b last:border-b-0"
          >
            <div class="flex items-center gap-3">
              <img
                :src="v.images?.[0] || placeholder"
                class="w-14 h-10 object-cover rounded"
              />
              <div>
                <div class="font-medium">{{ v.nom }} - {{ v.marque }}</div>
                <div class="text-xs text-gray-500">
                  {{ v.prix_jour }} / jour
                </div>
              </div>
            </div>
          </li>
        </ul>
      </div>

      <div class="bg-blue-50 p-4 rounded shadow">
        <h2 class="font-semibold mb-3">Demandes récentes</h2>
        <ul>
          <li
            v-for="d in recentDemandes"
            :key="d.id"
            class="py-2 border-b last:border-b-0"
          >
            <div class="text-sm">
              <strong>{{ d.client_nom }}</strong> — {{ d.voiture_nom }}
            </div>
            <div class="text-xs text-gray-500">
              {{ formatDate(d.date_demande) }} — {{ d.statut }}
            </div>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, computed } from "vue";
("");
import { useAdminStore } from "../../magasins/useAdminStore";
import { useRouter } from "vue-router";

const store = useAdminStore();
const router = useRouter();
const placeholder = "/assets/placeholder-car.png";

onMounted(async () => {
  await store.fetchVoitures(); // doit venir en premier
  await store.fetchDemandes();
  await store.fetchStats(); // vient seulement après
});

const stats = computed(() => store.statistiques);
const latestVoitures = computed(() =>
  store.voitures.slice().reverse().slice(0, 6)
);
const recentDemandes = computed(() =>
  store.demandes.slice().reverse().slice(0, 6)
);

function goTo(name, params = {}) {
  router.push({ name, query: params });
}

function formatDate(d) {
  return d ? new Date(d).toLocaleString() : "";
}
</script>

<style scoped></style>
