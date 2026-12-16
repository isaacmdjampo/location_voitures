<!-- frontend/src/admin/AdminEditCar.vue -->
<template>
  <div class="mx-auto w-full max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
      <router-link to="/admin/cars" class="mb-5 inline-flex min-h-10 items-center rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour aux véhicules</router-link>
    <h1 class="text-3xl font-black text-brand-900">Éditer la voiture</h1>

    <form
      v-if="loaded"
      @submit.prevent="submit"
      class="bg-white p-6 rounded shadow space-y-4"
    >
      <!-- mêmes champs que Add, pré-remplis -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input
          v-model="form.nom"
          placeholder="Nom"
          class="border px-3 py-2 rounded"
          required
        />
        <input
          v-model="form.marque"
          placeholder="Marque"
          class="border px-3 py-2 rounded"
          required
        />
        <input
          v-model.number="form.prix_jour"
          placeholder="Prix par jour"
          class="border px-3 py-2 rounded"
          type="number"
          required
        />
        <select v-model="form.carburant" class="border px-3 py-2 rounded">
          <option value="Essence">Essence</option>
          <option value="Diesel">Diesel</option>
          <option value="Electrique">Electrique</option>
          <option value="Hybride">Hybride</option>
        </select>
        <input
          v-model.number="form.portes"
          type="number"
          placeholder="Portes"
          class="border px-3 py-2 rounded"
        />
        <input
          v-model.number="form.places"
          type="number"
          placeholder="Places"
          class="border px-3 py-2 rounded"
        />
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="form.gps" />
          GPS
        </label>
        <label class="flex items-center gap-2">
          <input type="checkbox" v-model="form.climatisation" />
          Climatisation
        </label>
      </div>

      <div>
        <label class="block mb-1">Couleurs (séparées par des virgules)</label>
        <input
          v-model="form.couleurs"
          placeholder="bleu,blanc,noir"
          class="border px-3 py-2 rounded w-full"
        />
      </div>

      <div>
        <label class="block mb-1"
          >Images (laisser vide pour ne pas remplacer)</label
        >
        <input type="file" multiple @change="onFiles" />
        <div class="flex gap-2 mt-2">
          <img
            v-for="(p, i) in preview"
            :key="i"
            :src="p"
            class="w-20 h-14 object-cover rounded"
          />
        </div>
      </div>

      <div>
        <label class="block mb-1">Description</label>
        <textarea
          v-model="form.description"
          class="border px-3 py-2 rounded w-full"
        ></textarea>
      </div>

      <div class="flex justify-between">
        <button type="button" @click="goBack" class="px-4 py-2 border rounded">
          Annuler
        </button>
        <button
          type="submit"
          class="bg-yellow-600 text-white px-4 py-2 rounded"
        >
          Enregistrer
        </button>
      </div>
    </form>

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

const form = ref({});
const files = ref([]);
const preview = ref([]);
const loaded = ref(false);

function onFiles(e) {
  files.value = Array.from(e.target.files || []);
  preview.value = files.value.map((f) => URL.createObjectURL(f));
}

onMounted(async () => {
  try {
    const res = await axios.get(`/api/vehicules/${id}`);
    form.value = res.data;
    // si couleurs stored as array, convert to comma string
    if (Array.isArray(form.value.couleurs))
      form.value.couleurs = form.value.couleurs.join(",");
    loaded.value = true;
  } catch (e) {
    console.error(e);
    alert("Erreur chargement voiture");
  }
});

async function submit() {
  try {
    const fd = new FormData();
    for (const k in form.value) fd.append(k, form.value[k]);
    files.value.forEach((f) => fd.append("images[]", f));
    await axios.post(`/api/vehicules/${id}`, fd, {
      headers: { "Content-Type": "multipart/form-data" },
    });
    alert("Mis à jour");
    router.push({ name: "AdminCars" });
  } catch (e) {
    console.error(e);
    alert("Erreur mise à jour");
  }
}

function goBack() {
  router.back();
}
</script>

<style scoped></style>
