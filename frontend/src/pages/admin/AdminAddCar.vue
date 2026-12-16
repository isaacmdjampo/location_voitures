<template>
  <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
      <router-link to="/admin/cars" class="mb-5 inline-flex min-h-10 items-center rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour aux véhicules</router-link>
    <h1 class="text-3xl font-black text-brand-900">Ajouter une voiture</h1>

    <form
      @submit.prevent="submitForm"
      class="space-y-4 bg-blue-50 p-6 rounded shadow"
    >
      <!-- Informations générales -->
      <div>
        <h2 class="font-semibold mb-2">Informations générales</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium">Marque</label>
            <input
              v-model="form.marque"
              type="text"
              placeholder="Ex: Renault"
              class="input"
              required
            />
          </div>

          <div>
            <label class="block text-sm font-medium">Modèle</label>
            <input
              v-model="form.modele"
              type="text"
              placeholder="Ex: Clio"
              class="input"
              required
            />
          </div>

          <div>
            <label class="block text-sm font-medium">Version / Finition</label>
            <input
              v-model="form.version"
              type="text"
              placeholder="Ex: Intens"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium"
              >Année de fabrication</label
            >
            <input
              v-model="form.annee"
              type="number"
              placeholder="Ex: 2023"
              class="input"
              required
            />
          </div>

          <div>
            <label class="block text-sm font-medium"
              >Numéro de châssis (VIN)</label
            >
            <input
              v-model="form.vin"
              type="text"
              placeholder="Ex: VF1XXXXXX"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium">Statut du véhicule</label>
            <select v-model="form.statut" class="input">
              <option value="Disponible">Disponible</option>
              <option value="En maintenance">En maintenance</option>
              <option value="Vendu">Vendu</option>
              <option value="Retiré">Retiré</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">ID interne (SKU)</label>
            <input
              v-model="form.sku"
              type="text"
              placeholder="Ex: CLIO2023-01"
              class="input"
            />
          </div>
        </div>
      </div>

      <!-- Caractéristiques techniques -->
      <div>
        <h2 class="font-semibold mb-2">Caractéristiques techniques</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium">Carrosserie</label>
            <select v-model="form.carrosserie" class="input">
              <option>Berline</option>
              <option>SUV</option>
              <option>Citadine</option>
              <option>Monospace</option>
              <option>Utilitaire</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Type de carburant</label>
            <select v-model="form.carburant" class="input">
              <option>Essence</option>
              <option>Diesel</option>
              <option>Électrique</option>
              <option>Hybride</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Transmission</label>
            <select v-model="form.transmission" class="input">
              <option>Manuelle</option>
              <option>Automatique</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium">Nombre de sièges</label>
            <input
              v-model="form.nb_sieges"
              type="number"
              min="1"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium">Nombre de portes</label>
            <input
              v-model="form.nb_portes"
              type="number"
              min="2"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium"
              >Kilométrage actuel (km)</label
            >
            <input
              v-model="form.kilometrage"
              type="number"
              min="0"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium"
              >Consommation (L/100km)</label
            >
            <input
              v-model="form.consommation"
              type="number"
              step="0.1"
              class="input"
            />
          </div>

          <div>
            <label class="block text-sm font-medium"
              >Tarif journalier (€)</label
            >
            <input
              v-model="form.prix_jour"
              type="number"
              min="0"
              step="0.01"
              class="input"
              required
            />
          </div>
        </div>
      </div>

      <!-- Équipements / Options -->
      <div>
        <h2 class="font-semibold mb-2">Équipements / Options</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <label
            ><input type="checkbox" v-model="form.gps" /> GPS /
            Navigation</label
          >
          <label
            ><input type="checkbox" v-model="form.siege_enfant" /> Siège
            bébé</label
          >
          <label
            ><input type="checkbox" v-model="form.rehausseur" /> Rehausseur
            enfant</label
          >
          <label
            ><input type="checkbox" v-model="form.climatisation" />
            Climatisation</label
          >
        </div>
      </div>

      <!-- Image -->
      <div class="cursor-pointer">
        <label class="block text-sm font-medium">Image du véhicule</label>
        <input type="file" @change="onFileChange" class="cursor-pointer" />
      </div>

      <button
        type="submit"
        class="mt-4 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
      >
        Ajouter la voiture
      </button>
    </form>
  </div>
</template>

<script setup>
import { reactive } from "vue";
import { useAdminStore } from "../../magasins/useAdminStore";

const store = useAdminStore();

const form = reactive({
  marque: "",
  modele: "",
  version: "",
  annee: null,
  vin: "",
  statut: "Disponible",
  sku: "",
  carrosserie: "",
  carburant: "",
  transmission: "",
  nb_sieges: 5,
  nb_portes: 4,
  kilometrage: 0,
  consommation: 0,
  prix_jour: 0,
  gps: false,
  siege_enfant: false,
  rehausseur: false,
  climatisation: false,
  image: null,
});

function onFileChange(event) {
  const file = event.target.files[0];
  if (file) form.image = URL.createObjectURL(file);
}

function submitForm() {
  const newVoiture = { ...form, id: Date.now() };
  store.addVoiture(newVoiture);
  alert("Voiture ajoutée avec succès !");
  // Reset formulaire
  Object.keys(form).forEach((key) => {
    if (typeof form[key] === "boolean") form[key] = false;
    else form[key] = "";
  });
  form.nb_sieges = 5;
  form.nb_portes = 4;
  form.statut = "Disponible";
}
</script>

<style scoped>
.input {
  width: 100%;
  padding: 0.5rem;
  border: 1px solid #d1d5db;
  border-radius: 0.375rem;
  font-size: 1rem;
}
</style>
