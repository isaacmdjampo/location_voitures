<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-5"><router-link to="/admin" class="inline-flex min-h-10 items-center rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour au dashboard</router-link></div><div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"><div><p class="text-xs font-bold uppercase tracking-wide text-blue-500">Flotte</p><h1 class="mt-3 text-3xl font-black text-brand-900">Gestion des voitures</h1><p class="mt-2 text-sm text-blue-700">Consultez, recherchez et gérez les véhicules de votre catalogue.</p></div><router-link to="/admin/cars/add" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-extrabold text-white shadow-lg shadow-blue-200 hover:bg-brand-700">Ajouter une voiture <span class="ml-2">+</span></router-link></div>

    <div class="mt-8 rounded-2xl border border-blue-100 bg-white p-5 shadow-lg shadow-blue-100"><div class="flex flex-col gap-3 lg:flex-row"><label class="flex-1"><span class="sr-only">Rechercher</span><input v-model="q" placeholder="Rechercher par nom ou marque" class="min-h-12 w-full rounded-lg border border-blue-200 px-4 text-sm text-brand-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100" /></label><label><span class="sr-only">Filtrer par statut</span><select v-model="filterStatus" class="min-h-12 w-full rounded-lg border border-blue-200 bg-white px-3 text-sm text-brand-900 lg:w-48"><option value="">Tous les statuts</option><option value="available">Disponible</option><option value="reserved">Réservé</option><option value="rented">Loué</option><option value="maintenance">Indisponible</option></select></label><button class="min-h-12 rounded-lg border border-brand-600 px-5 text-sm font-bold text-brand-700 hover:bg-brand-50" @click="resetFilters">Réinitialiser</button></div><div class="mt-4 grid grid-cols-1 gap-3 border-t border-blue-100 pt-4 sm:grid-cols-2 lg:grid-cols-4"><select v-model="filterType" class="min-h-11 rounded-lg border border-blue-200 bg-white px-3 text-sm text-brand-900"><option value="">Tous les types</option><option v-for="type in uniqueTypes" :key="type" :value="type">{{ type }}</option></select><select v-model="filterColor" class="min-h-11 rounded-lg border border-blue-200 bg-white px-3 text-sm text-brand-900"><option value="">Toutes les couleurs</option><option v-for="color in uniqueColors" :key="color" :value="color">{{ color }}</option></select><select v-model="filterFuel" class="min-h-11 rounded-lg border border-blue-200 bg-white px-3 text-sm text-brand-900"><option value="">Tous les carburants</option><option v-for="fuel in uniqueFuels" :key="fuel" :value="fuel">{{ fuel }}</option></select><input v-model.number="filterSeats" type="number" min="1" placeholder="Places minimum" class="min-h-11 rounded-lg border border-blue-200 px-3 text-sm text-brand-900" /></div><p class="mt-4 text-xs font-bold text-brand-600">{{ affichage.length }} véhicule{{ affichage.length > 1 ? 's' : '' }} affiché{{ affichage.length > 1 ? 's' : '' }}</p></div>

    <div v-if="affichage.length" class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3"><article v-for="vehicle in affichage" :key="vehicle.id" class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-lg shadow-blue-100"><img :src="vehicle.images?.[0] || placeholder" :alt="vehicle.nom || 'Véhicule'" class="h-48 w-full object-cover" /><div class="p-5"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-blue-500">{{ vehicle.marque }} · {{ vehicle.annee || vehicle.serie }}</p><h2 class="mt-1 text-xl font-black text-brand-900">{{ vehicle.nom || vehicle.modele || 'Véhicule sans nom' }}</h2></div><span class="rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-bold text-brand-700">{{ vehicle.disponible ? 'Disponible' : 'Indisponible' }}</span></div><div class="mt-4 grid grid-cols-2 gap-2 text-xs text-blue-700"><span>{{ vehicle.prix_jour }} € / jour</span><span>{{ vehicle.places }} places</span><span>{{ vehicle.carburant }}</span><span>{{ vehicle.transmission }}</span></div><div class="mt-5 grid grid-cols-2 gap-3"><router-link :to="{ name: 'AdminCarDetails', params: { id: vehicle.id } }" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-600 text-sm font-bold text-brand-700 hover:bg-brand-50">Voir</router-link><router-link :to="{ name: 'AdminEditCar', params: { id: vehicle.id } }" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white hover:bg-brand-700">Modifier</router-link></div><button class="mt-3 min-h-10 w-full rounded-lg border border-blue-200 text-sm font-bold text-blue-700 hover:bg-brand-50" @click="toggleAvailability(vehicle)">{{ vehicle.disponible ? 'Marquer indisponible' : 'Rendre disponible' }}</button><button class="mt-2 min-h-10 w-full rounded-lg border border-blue-200 text-sm font-bold text-blue-700 hover:bg-brand-50" @click="supprimer(vehicle.id)">Supprimer</button></div></article></div>
    <div v-else class="mt-8 rounded-2xl border border-blue-100 bg-white px-6 py-16 text-center text-blue-700 shadow-sm">Aucune voiture ne correspond à ces critères.</div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import axios from "axios";
import { useAdminStore } from "../../magasins/useAdminStore";

const store = useAdminStore();
const route = useRoute();
const q = ref("");
const filterStatus = ref(route.query.filter === "available" ? "available" : "");
const filterType = ref("");
const filterColor = ref("");
const filterFuel = ref("");
const filterSeats = ref(null);
const placeholder = "/assets/placeholder-car.png";

onMounted(() => store.fetchVoitures());

const affichage = computed(() => {
  const term = q.value.toLowerCase().trim();
  let list = store.voitures || [];
  if (term) list = list.filter((vehicle) => (vehicle.nom || vehicle.modele || "").toLowerCase().includes(term) || (vehicle.marque || "").toLowerCase().includes(term));
  if (filterStatus.value === "available") list = list.filter((vehicle) => vehicle.disponible === true);
  if (filterStatus.value === "reserved") list = list.filter((vehicle) => ["reserved", "reserve", "réservée"].includes(vehicle.statut || vehicle.status));
  if (filterStatus.value === "rented") list = list.filter((vehicle) => ["rented", "enLocation", "loué"].includes(vehicle.statut || vehicle.status));
  if (filterStatus.value === "maintenance") list = list.filter((vehicle) => !vehicle.disponible || vehicle.status === "maintenance");
  if (filterType.value) list = list.filter((vehicle) => vehicle.type === filterType.value);
  if (filterColor.value) list = list.filter((vehicle) => vehicle.couleur === filterColor.value);
  if (filterFuel.value) list = list.filter((vehicle) => vehicle.carburant === filterFuel.value);
  if (filterSeats.value) list = list.filter((vehicle) => Number(vehicle.places) >= Number(filterSeats.value));
  return list;
});

const uniqueTypes = computed(() => [...new Set((store.voitures || []).map((vehicle) => vehicle.type).filter(Boolean))]);
const uniqueColors = computed(() => [...new Set((store.voitures || []).map((vehicle) => vehicle.couleur).filter(Boolean))]);
const uniqueFuels = computed(() => [...new Set((store.voitures || []).map((vehicle) => vehicle.carburant).filter(Boolean))]);

function resetFilters() { q.value = ""; filterStatus.value = ""; filterType.value = ""; filterColor.value = ""; filterFuel.value = ""; filterSeats.value = null; }
function toggleAvailability(vehicle) { store.setVehicleAvailability(vehicle.id, !vehicle.disponible); }

async function supprimer(id) {
  if (!confirm("Confirmer la suppression ?")) return;
  try { await axios.delete(`/api/vehicules/${id}`); await store.fetchVoitures(); alert("Voiture supprimée."); } catch (error) { console.error(error); alert("La suppression nécessite la connexion au backend Laravel."); }
}
</script>
