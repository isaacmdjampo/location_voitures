<!-- frontend/src/admin/AdminCars.vue -->
<template>
  <div class="p-6 max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-xl font-bold">Gestion des voitures</h1>
      <router-link
        to="/admin/cars/add"
        class="bg-blue-600 text-white px-4 py-2 rounded"
        >Ajouter une voiture</router-link
      >
    </div>

    <ul>
      <li
        v-for="v in store.voitures"
        :key="v.id"
        class="flex items-center justify-between py-2 border-b"
      >
        <div class="flex items-center gap-3">
          <img
            :src="v.images?.[0] || placeholder"
            class="w-16 h-10 object-cover rounded"
          />
          <div>
            <div>{{ v.nom }} - {{ v.marque }}</div>
            <div class="text-xs text-gray-500">{{ v.prix_jour }} € / jour</div>
          </div>
        </div>
        <button
          @click="store.removeVoiture(v.id)"
          class="px-2 py-1 text-white bg-red-500 rounded hover:bg-red-600"
        >
          Retirer
        </button>
      </li>
    </ul>

    <div class="mb-4 flex gap-3">
      <input
        v-model="q"
        placeholder="Rechercher (nom, marque)"
        class="border px-3 py-2 rounded w-1/3"
      />
      <select v-model="filterStatus" class="border px-3 py-2 rounded">
        <option value="">Tous</option>
        <option value="available">Disponible</option>
        <option value="reserved">Réservé</option>
        <option value="rented">Loué</option>
      </select>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="v in affichage"
        :key="v.id"
        class="bg-white p-4 rounded shadow"
      >
        <div class="mb-3 flex gap-3">
          <img
            :src="v.images?.[0] || placeholder"
            class="w-24 h-16 object-cover rounded"
          />
          <div>
            <div class="font-semibold">{{ v.nom }} — {{ v.marque }}</div>
            <div class="text-xs text-gray-500">{{ v.prix_jour }} / jour</div>
            <div class="text-xs mt-1">
              <span
                class="px-2 py-1 rounded text-xs"
                :class="
                  v.disponible
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-700'
                "
              >
                {{ v.disponible ? "Disponible" : "Indisponible" }}
              </span>
            </div>
          </div>
        </div>

        <div class="flex justify-between items-center">
          <div class="flex gap-2">
            <router-link
              :to="{ name: 'AdminCarDetails', params: { id: v.id } }"
              class="text-sm text-blue-600"
              >Voir</router-link
            >
            <router-link
              :to="{ name: 'AdminEditCar', params: { id: v.id } }"
              class="text-sm text-yellow-600"
              >Éditer</router-link
            >
          </div>
          <button @click="supprimer(v.id)" class="text-sm text-red-600">
            Supprimer
          </button>
        </div>
      </div>
    </div>

    <div v-if="affichage.length === 0" class="text-center text-gray-500 mt-6">
      Aucune voiture trouvée.
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useAdminStore } from "../../magasins/useAdminStore";
import axios from "axios";

const store = useAdminStore();
const q = ref("");
const filterStatus = ref("");
const placeholder = "/assets/placeholder-car.png";

onMounted(async () => {
  await store.fetchVoitures();
});

const affichage = computed(() => {
  let list = store.voitures || [];
  if (q.value) {
    const term = q.value.toLowerCase();
    list = list.filter(
      (v) =>
        v.nom.toLowerCase().includes(term) ||
        (v.marque && v.marque.toLowerCase().includes(term))
    );
  }
  if (filterStatus.value === "available")
    list = list.filter((v) => v.disponible);
  if (filterStatus.value === "reserved")
    list = list.filter((v) => v.statut === "reserved");
  if (filterStatus.value === "rented")
    list = list.filter((v) => v.statut === "rented");
  return list;
});

async function supprimer(id) {
  if (!confirm("Confirmer la suppression ?")) return;
  try {
    await axios.delete(`/api/vehicules/${id}`);
    // rafraîchir la liste
    await store.fetchVoitures();
    alert("Supprimé");
  } catch (e) {
    console.error(e);
    alert("Erreur suppression");
  }
}
</script>

<style scoped></style>
