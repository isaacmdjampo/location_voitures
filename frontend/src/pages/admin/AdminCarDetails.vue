<template>
  <div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <button @click="goBack" class="mb-5 min-h-10 rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour aux véhicules</button>

    <div v-if="voiture" class="space-y-6">
      <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-lg shadow-blue-100">
        <div class="grid lg:grid-cols-[0.9fr_1.1fr]">
          <img :src="voiture.images?.[0] || placeholder" :alt="voiture.nom || 'Véhicule'" class="h-64 w-full object-cover lg:h-full lg:min-h-[340px]" />
          <div class="p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-xs font-extrabold uppercase tracking-[0.16em] text-brand-600">{{ voiture.marque }} · {{ voiture.annee || voiture.serie }}</p><h1 class="mt-2 text-3xl font-black text-brand-900">{{ voiture.nom || voiture.modele }}</h1></div><span class="rounded-full bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700">{{ statusLabel(voiture.status || voiture.statut) }}</span></div>
            <p class="mt-4 text-sm leading-6 text-blue-700">{{ voiture.description || 'Aucune description disponible.' }}</p>
            <div class="mt-6 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3"><div v-for="item in vehicleFacts" :key="item.label" class="rounded-lg bg-brand-50 p-3"><span class="block text-[10px] font-bold uppercase tracking-wide text-blue-500">{{ item.label }}</span><strong class="mt-1 block text-brand-900">{{ item.value }}</strong></div></div>
          </div>
        </div>
      </section>

      <section class="rounded-2xl border border-blue-100 bg-white p-5 shadow-lg shadow-blue-100 sm:p-6"><div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><p class="text-xs font-extrabold uppercase tracking-[0.16em] text-brand-600">Suivi client</p><h2 class="mt-2 text-2xl font-black text-brand-900">Personnes liées à ce véhicule</h2><p class="mt-2 text-sm text-blue-700">Réservations et locations associées à {{ voiture.nom || voiture.modele }}.</p></div><span class="rounded-full bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700">{{ liens.length }} demande{{ liens.length > 1 ? 's' : '' }}</span></div>
        <div v-if="liens.length" class="mt-5 space-y-3"><article v-for="lien in visibleLiens" :key="lien.id" class="flex flex-col justify-between gap-3 rounded-xl border border-blue-100 bg-brand-50 p-4 sm:flex-row sm:items-center"><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><strong class="text-sm text-brand-900">{{ lien.client_nom }}</strong><span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-brand-700">{{ lien.type === 'location' ? 'Location' : 'Réservation' }}</span></div><div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-blue-700"><span>{{ lien.client_email || 'Email non renseigné' }}</span><span>{{ lien.client_tel || 'Téléphone non renseigné' }}</span></div></div><div class="shrink-0 text-left text-xs text-blue-700 sm:text-right"><strong class="block text-brand-900">{{ lien.date_debut }} → {{ lien.date_fin }}</strong><span>{{ lien.heure_debut || '09:00' }} - {{ lien.heure_fin || '18:00' }}</span></div></article><button v-if="liens.length > previewLimit" class="min-h-11 w-full rounded-lg border border-brand-600 text-sm font-bold text-brand-700 hover:bg-brand-50" @click="showAll = !showAll">{{ showAll ? 'Réduire la liste' : `Afficher les ${liens.length} demandes` }}</button></div><div v-else class="mt-5 rounded-xl bg-brand-50 p-5 text-sm text-blue-700">Aucune réservation ou location liée à ce véhicule.</div>
      </section>
    </div>
    <div v-else class="rounded-2xl border border-blue-100 bg-white p-12 text-center text-blue-700 shadow-sm">Véhicule introuvable.</div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAdminStore } from "../../magasins/useAdminStore";

const route = useRoute();
const router = useRouter();
const store = useAdminStore();
const voiture = ref(null);
const showAll = ref(false);
const placeholder = "/assets/placeholder-car.png";
const previewLimit = 3;

onMounted(async () => {
  await store.fetchVoitures();
  voiture.value = store.voitures.find((item) => String(item.id) === String(route.params.id)) || null;
});

const liens = computed(() => {
  if (!voiture.value) return [];
  return store.demandes.filter((demande) => demande.voiture_nom === voiture.value.nom);
});
const visibleLiens = computed(() => showAll.value ? liens.value : liens.value.slice(0, previewLimit));
const vehicleFacts = computed(() => [
  { label: "Prix / jour", value: `${voiture.value?.prix_jour || 0} €` },
  { label: "Places", value: voiture.value?.places || voiture.value?.sieges || "—" },
  { label: "Carburant", value: voiture.value?.carburant || "—" },
  { label: "Transmission", value: voiture.value?.transmission || "—" },
  { label: "Couleur", value: voiture.value?.couleur || "—" },
  { label: "Kilométrage", value: voiture.value?.kilometrage ? `${voiture.value.kilometrage} km` : "—" },
]);

function statusLabel(status) { return { available: "Disponible", rented: "En location", reserved: "Réservé", maintenance: "Indisponible", unavailable: "Indisponible" }[status] || status || "À vérifier"; }
function goBack() { router.push({ name: "AdminCars" }); }
</script>
