<template>
  <div class="catalogue" data-motion="manual">
    <section class="fleet-hero">
      <p class="eyebrow" data-reveal>Notre flotte</p>
      <h1 class="fleet-hero__title" data-split-now>Trouvez la voiture<br />qui vous <em class="font-serif-accent">ressemble.</em></h1>
      <p class="fleet-hero__lead" data-reveal>Indiquez vos dates pour ne voir que les voitures libres, puis affinez.</p>
    </section>

    <!-- Barre de recherche : dates + texte -->
    <form class="searchbar" data-reveal role="search" @submit.prevent="appliquerDates">
      <label class="field">
        <span>Départ</span>
        <input v-model="saisie.debutDate" type="date" :min="aujourdhui" @change="corrigerRetour" />
      </label>
      <label class="field field--time">
        <span>Heure</span>
        <input v-model="saisie.debutHeure" type="time" step="1800" />
      </label>
      <label class="field">
        <span>Retour</span>
        <input v-model="saisie.finDate" type="date" :min="saisie.debutDate || aujourdhui" />
      </label>
      <label class="field field--time">
        <span>Heure</span>
        <input v-model="saisie.finHeure" type="time" step="1800" />
      </label>
      <label class="field field--grow">
        <span>Modèle ou marque</span>
        <input v-model.trim="saisie.q" type="search" placeholder="Tesla, SUV, Toyota…" autocomplete="off" @input="rechercheDifferee" />
      </label>
      <button type="submit" class="btn btn-primary searchbar__submit">Rechercher</button>
      <p v-if="erreurDates" class="searchbar__error" role="alert">{{ erreurDates }}</p>
    </form>

    <div class="catalogue__layout">
      <!-- Filtres -->
      <aside class="filters" :class="{ 'is-open': filtresOuverts }" aria-label="Filtres">
        <button type="button" class="filters__toggle" :aria-expanded="filtresOuverts" aria-controls="filters-panel" @click="filtresOuverts = !filtresOuverts">
          Filtres<span v-if="nbFiltresActifs" class="filters__count">{{ nbFiltresActifs }}</span>
          <span aria-hidden="true" class="filters__chevron">⌄</span>
        </button>

        <div id="filters-panel" class="filters__panel">
          <fieldset class="filters__group">
            <legend>Catégorie</legend>
            <div class="chips">
              <label v-for="c in facettes.categories" :key="c.slug" class="chip">
                <input v-model="saisie.categories" type="checkbox" :value="c.slug" @change="appliquer" />
                <span>{{ c.nom }} <small>{{ c.nb }}</small></span>
              </label>
            </div>
          </fieldset>

          <label class="filters__group field">
            <span>Prise en charge</span>
            <select v-model="saisie.agence" @change="appliquer">
              <option value="">Toutes les agences</option>
              <option v-for="a in agences" :key="a.id" :value="String(a.id)">{{ a.nom }}</option>
            </select>
          </label>

          <div class="filters__row">
            <label class="field">
              <span>Énergie</span>
              <select v-model="saisie.carburant" @change="appliquer">
                <option value="">Toutes</option>
                <option v-for="c in facettes.carburants" :key="c" :value="c">{{ libelle(c) }}</option>
              </select>
            </label>
            <label class="field">
              <span>Boîte</span>
              <select v-model="saisie.transmission" @change="appliquer">
                <option value="">Toutes</option>
                <option v-for="t in facettes.transmissions" :key="t" :value="t">{{ libelle(t) }}</option>
              </select>
            </label>
          </div>

          <label class="field filters__group">
            <span>Places minimum</span>
            <select v-model="saisie.places_min" @change="appliquer">
              <option value="">Peu importe</option>
              <option v-for="n in facettes.places" :key="n" :value="String(n)">{{ n }} places et plus</option>
            </select>
          </label>

          <label class="filters__group range">
            <span>Budget maximum <strong>{{ saisie.prix_max ? `${formatNombre(saisie.prix_max)} FCFA / jour` : "aucun" }}</strong></span>
            <input v-model.number="saisie.prix_max" type="range" :min="facettes.prix.min" :max="facettes.prix.max" step="1000" @change="appliquer" />
          </label>

          <label class="switch">
            <input v-model="saisie.chauffeur" type="checkbox" @change="appliquer" />
            <span>Avec chauffeur possible</span>
          </label>

          <button v-if="nbFiltresActifs" type="button" class="filters__reset" @click="reinitialiser">Effacer les filtres</button>
        </div>
      </aside>

      <!-- Résultats -->
      <section class="results" aria-labelledby="results-title">
        <div class="results__head">
          <h2 id="results-title" class="results__count" aria-live="polite">
            <template v-if="chargement && !vehicules.length">Recherche en cours…</template>
            <template v-else>{{ total }} véhicule{{ total > 1 ? "s" : "" }}<span v-if="periode"> libre{{ total > 1 ? "s" : "" }} {{ resumePeriode }}</span></template>
          </h2>
          <label class="field field--inline">
            <span>Trier par</span>
            <select v-model="saisie.tri" @change="appliquer">
              <option value="recommande">Recommandés</option>
              <option value="prix_asc">Prix croissant</option>
              <option value="prix_desc">Prix décroissant</option>
              <option value="populaire">Les plus loués</option>
              <option value="note">Mieux notés</option>
              <option value="recent">Plus récents</option>
            </select>
          </label>
        </div>

        <p v-if="periode" class="results__mode">
          <strong>{{ periode.mode === "location" ? "Location immédiate" : "Réservation" }}</strong>
          — {{ periode.mode === "location" ? "départ aujourd'hui, récupérez la voiture dans l'heure." : "la voiture vous est garantie à la date choisie." }}
        </p>

        <!-- Erreur -->
        <div v-if="erreur" class="state state--error" role="alert">
          <p class="state__title">Impossible d'afficher les véhicules.</p>
          <p>{{ erreur }}</p>
          <button type="button" class="btn btn-primary" @click="charger()">Réessayer</button>
        </div>

        <!-- Vide -->
        <div v-else-if="!chargement && !vehicules.length" class="state">
          <p class="state__title">Aucune voiture ne correspond{{ periode ? " à ces dates" : "" }}.</p>
          <p>{{ periode ? "Essayez d'avancer ou de décaler votre départ, ou retirez un filtre." : "Retirez un filtre pour élargir la recherche." }}</p>
          <div class="state__actions">
            <button v-if="nbFiltresActifs" type="button" class="btn btn-primary" @click="reinitialiser">Effacer les filtres</button>
            <button v-if="periode" type="button" class="btn btn-ghost" @click="retirerDates">Voir sans dates</button>
          </div>
        </div>

        <template v-else>
          <transition-group name="list" tag="div" class="results__grid" :class="{ 'is-refreshing': chargement && vehicules.length }">
            <VehicleCard v-for="vehicule in vehicules" :key="vehicule.id" :vehicule="vehicule" :periode="Boolean(periode)" @reserve="reserver" @rent="louer" />
          </transition-group>
          <div v-if="chargement && !vehicules.length" class="results__grid" aria-hidden="true">
            <div v-for="n in 6" :key="n" class="skeleton-card"><span class="skeleton-card__media"></span><span></span><span></span><span></span></div>
          </div>
          <div v-if="page < dernierePage" class="results__more">
            <button type="button" class="btn btn-ghost" :disabled="chargement" @click="charger(page + 1)">
              {{ chargement ? "Chargement…" : `Voir plus (${total - vehicules.length} restant${total - vehicules.length > 1 ? "s" : ""})` }}
            </button>
          </div>
        </template>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import VehicleCard from "../components/VehicleCard.vue";
import { catalogue, referentiel } from "../api/catalogue";
import { dateCourte, formatNombre, libelle } from "../utils/format";

const route = useRoute();
const router = useRouter();

const PAR_PAGE = 12;
const vehicules = ref([]);
const total = ref(0);
const page = ref(1);
const dernierePage = ref(1);
const periode = ref(null);
const chargement = ref(true);
const erreur = ref("");
const erreurDates = ref("");
const filtresOuverts = ref(false);
const agences = ref([]);
const facettes = reactive({ categories: [], carburants: [], transmissions: [], places: [], prix: { min: 0, max: 150000 } });

const aujourdhui = (() => {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 10);
})();

const saisie = reactive({
  q: "", categories: [], agence: "", carburant: "", transmission: "", places_min: "", prix_max: 0, chauffeur: false, tri: "recommande",
  debutDate: "", debutHeure: "10:00", finDate: "", finHeure: "10:00",
});

const nbFiltresActifs = computed(() => [
  saisie.categories.length, saisie.agence, saisie.carburant, saisie.transmission, saisie.places_min,
  saisie.prix_max && saisie.prix_max < facettes.prix.max, saisie.chauffeur, saisie.q,
].filter(Boolean).length);

const resumePeriode = computed(() => (periode.value ? `du ${dateCourte(periode.value.debut)} au ${dateCourte(periode.value.fin)}` : ""));

// --------------------------------------------------------------- URL ⇄ formulaire
// L'URL porte toute la recherche : on peut la partager ou revenir en arrière.
function lireUrl(query) {
  const texte = (k) => (typeof query[k] === "string" ? query[k] : "");
  saisie.q = texte("q");
  saisie.categories = texte("categorie").split(",").filter(Boolean);
  saisie.agence = texte("agence");
  saisie.carburant = texte("carburant");
  saisie.transmission = texte("transmission");
  saisie.places_min = texte("places_min");
  saisie.prix_max = Number(texte("prix_max")) || 0;
  saisie.chauffeur = texte("chauffeur") === "1";
  saisie.tri = texte("tri") || "recommande";
  const [dd, dh] = texte("debut").split("T");
  const [fd, fh] = texte("fin").split("T");
  saisie.debutDate = dd || "";
  saisie.debutHeure = dh?.slice(0, 5) || "10:00";
  saisie.finDate = fd || "";
  saisie.finHeure = fh?.slice(0, 5) || "10:00";
}

function versUrl() {
  const q = {
    q: saisie.q,
    categorie: saisie.categories.join(","),
    agence: saisie.agence,
    carburant: saisie.carburant,
    transmission: saisie.transmission,
    places_min: saisie.places_min,
    prix_max: saisie.prix_max && saisie.prix_max < facettes.prix.max ? String(saisie.prix_max) : "",
    chauffeur: saisie.chauffeur ? "1" : "",
    tri: saisie.tri !== "recommande" ? saisie.tri : "",
    debut: saisie.debutDate && saisie.finDate ? `${saisie.debutDate}T${saisie.debutHeure}` : "",
    fin: saisie.debutDate && saisie.finDate ? `${saisie.finDate}T${saisie.finHeure}` : "",
  };
  return Object.fromEntries(Object.entries(q).filter(([, v]) => v));
}

function appliquer() {
  router.replace({ name: "PageVehicules", query: versUrl() });
}

let minuterie;
function rechercheDifferee() {
  clearTimeout(minuterie);
  minuterie = setTimeout(appliquer, 350);
}

function corrigerRetour() {
  if (saisie.debutDate && (!saisie.finDate || saisie.finDate <= saisie.debutDate)) {
    const d = new Date(`${saisie.debutDate}T12:00`);
    d.setDate(d.getDate() + 1);
    saisie.finDate = d.toISOString().slice(0, 10);
  }
}

function appliquerDates() {
  erreurDates.value = "";
  if (Boolean(saisie.debutDate) !== Boolean(saisie.finDate)) {
    erreurDates.value = "Indiquez une date de départ et une date de retour.";
    return;
  }
  if (saisie.debutDate && `${saisie.finDate}T${saisie.finHeure}` <= `${saisie.debutDate}T${saisie.debutHeure}`) {
    erreurDates.value = "Le retour doit être après le départ.";
    return;
  }
  appliquer();
}

function retirerDates() {
  saisie.debutDate = "";
  saisie.finDate = "";
  appliquer();
}

function reinitialiser() {
  Object.assign(saisie, { q: "", categories: [], agence: "", carburant: "", transmission: "", places_min: "", prix_max: facettes.prix.max, chauffeur: false });
  appliquer();
}

// --------------------------------------------------------------- Chargement
let requeteEnCours;
async function charger(numero = 1) {
  requeteEnCours?.abort();
  requeteEnCours = new AbortController();
  chargement.value = true;
  erreur.value = "";
  try {
    const reponse = await catalogue.lister({ ...route.query, page: numero, par_page: PAR_PAGE }, { signal: requeteEnCours.signal });
    vehicules.value = numero === 1 ? reponse.data : [...vehicules.value, ...reponse.data];
    total.value = reponse.meta.total;
    page.value = reponse.meta.current_page;
    dernierePage.value = reponse.meta.last_page;
    periode.value = reponse.periode;
    chargement.value = false;
  } catch (e) {
    if (e.code === "ERR_CANCELED") return; // remplacée par une recherche plus récente
    chargement.value = false;
    if (e.statut === 422 && (e.champs.debut || e.champs.fin)) {
      // Dates refusées par le serveur (passées, trop courtes…) : on l'explique près des dates
      erreurDates.value = (e.champs.debut || e.champs.fin)[0];
      vehicules.value = [];
      total.value = 0;
      periode.value = null;
      return;
    }
    erreur.value = e.message;
  }
}

async function chargerFacettes() {
  const [f, a] = await Promise.allSettled([catalogue.filtres(), referentiel.agences()]);
  if (f.status === "fulfilled") {
    Object.assign(facettes, { ...f.value, categories: f.value.categories.filter((c) => c.nb > 0) });
    if (!saisie.prix_max) saisie.prix_max = facettes.prix.max;
  }
  if (a.status === "fulfilled") agences.value = a.value;
}

// --------------------------------------------------------------- Actions
function requeteReservation(vehicule) {
  const q = {};
  if (route.query.debut) q.debut = route.query.debut;
  if (route.query.fin) q.fin = route.query.fin;
  q.agence = route.query.agence || vehicule.agence?.id || "";
  return Object.fromEntries(Object.entries(q).filter(([, v]) => v));
}

function reserver(vehicule) {
  router.push({ name: "Reservation", params: { id: vehicule.slug }, query: requeteReservation(vehicule) });
}

function louer(vehicule) {
  router.push({ name: "Louer", params: { id: vehicule.slug }, query: requeteReservation(vehicule) });
}

watch(() => route.query, (query) => {
  if (route.name !== "PageVehicules") return;
  erreurDates.value = "";
  lireUrl(query);
  if (!saisie.prix_max) saisie.prix_max = facettes.prix.max;
  charger();
});

onMounted(() => {
  lireUrl(route.query);
  chargerFacettes();
  charger();
});

onBeforeUnmount(() => {
  clearTimeout(minuterie);
  requeteEnCours?.abort();
});
</script>

<style scoped>
.catalogue { padding-bottom: 5rem; }

.fleet-hero { width: min(100% - 2 * var(--gutter, 1.25rem), 80rem); margin: 0 auto; padding: 2rem 0 2.5rem; }
.fleet-hero__title { margin-top: 1.2rem; font-size: clamp(2.8rem, 8vw, 8rem); font-weight: 800; line-height: 0.92; letter-spacing: -0.05em; }
.fleet-hero__title em { color: var(--accent-text); }
.fleet-hero__lead { margin-top: 1.5rem; max-width: 36rem; color: var(--muted); line-height: 1.7; }

/* Champs partagés */
.field { display: grid; gap: 0.4rem; min-width: 0; }
.field > span { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.field input, .field select {
  min-height: 48px;
  width: 100%;
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 0 0.9rem;
  background: var(--field-bg);
  color: var(--text);
  font: inherit;
  font-size: 0.92rem;
  transition: border-color 200ms ease, background 200ms ease;
}
.field input:focus-visible, .field select:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; background: var(--field-bg-focus); }
.field--inline { grid-auto-flow: column; align-items: center; gap: 0.7rem; }
.field--inline select { min-height: 42px; }

/* Barre de recherche */
.searchbar {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
  width: min(100% - 2 * var(--gutter, 1.25rem), 80rem);
  margin: 0 auto 2.5rem;
  border: 1px solid var(--line);
  border-radius: 24px;
  padding: 1rem;
  background: var(--surface);
}
.field--grow, .searchbar__submit, .searchbar__error { grid-column: 1 / -1; }
.searchbar__submit { min-height: 48px; }
.searchbar__error { color: var(--accent-text); font-size: 0.88rem; font-weight: 700; }
@media (min-width: 1024px) {
  .searchbar { grid-template-columns: 1fr 0.6fr 1fr 0.6fr 1.6fr auto; align-items: end; }
  .field--grow, .searchbar__submit { grid-column: auto; }
}

/* Mise en page */
.catalogue__layout { display: grid; gap: 2rem; width: min(100% - 2 * var(--gutter, 1.25rem), 80rem); margin: 0 auto; }
@media (min-width: 1024px) { .catalogue__layout { grid-template-columns: 17rem minmax(0, 1fr); align-items: start; } }

/* Filtres */
.filters { border: 1px solid var(--line); border-radius: 24px; background: var(--surface); }
@media (min-width: 1024px) { .filters { position: sticky; top: 6.5rem; } }
.filters__toggle { display: flex; width: 100%; min-height: 52px; align-items: center; gap: 0.6rem; padding: 0 1.2rem; font-weight: 800; color: var(--text); }
.filters__count { display: grid; min-width: 1.5rem; height: 1.5rem; place-items: center; border-radius: 999px; background: var(--accent); color: var(--accent-ink); font-size: 0.75rem; }
.filters__chevron { margin-left: auto; transition: transform 300ms var(--ease-out, ease); }
.filters.is-open .filters__chevron { transform: rotate(180deg); }
.filters__panel { display: none; gap: 1.3rem; padding: 0 1.2rem 1.4rem; }
.filters.is-open .filters__panel { display: grid; }
@media (min-width: 1024px) {
  .filters__toggle { pointer-events: none; }
  .filters__chevron { display: none; }
  .filters__panel { display: grid; }
}
.filters__group { border: 0; padding: 0; margin: 0; }
.filters__group legend { margin-bottom: 0.6rem; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.filters__row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.7rem; }
.filters__reset { justify-self: start; font-size: 0.85rem; font-weight: 700; color: var(--accent-text); text-decoration: underline; text-underline-offset: 3px; }

.chips { display: flex; flex-wrap: wrap; gap: 0.45rem; }
.chip input { position: absolute; opacity: 0; pointer-events: none; }
.chip span { display: inline-flex; min-height: 38px; align-items: center; gap: 0.35rem; border: 1px solid var(--line); border-radius: 999px; padding: 0 0.85rem; font-size: 0.84rem; font-weight: 700; cursor: pointer; transition: border-color 200ms ease, background 200ms ease, color 200ms ease; }
.chip span small { font-weight: 600; color: var(--muted); }
.chip:hover span { border-color: var(--line-strong); }
.chip input:checked + span { border-color: var(--accent); background: var(--accent); color: var(--accent-ink); }
.chip input:checked + span small { color: inherit; opacity: 0.7; }
.chip input:focus-visible + span { outline: 2px solid var(--accent); outline-offset: 2px; }

.range { display: grid; gap: 0.6rem; }
.range > span { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.range strong { display: block; margin-top: 0.3rem; font-size: 0.9rem; letter-spacing: 0; text-transform: none; color: var(--text); }
.range input { width: 100%; accent-color: var(--accent); }

.switch { display: flex; min-height: 44px; align-items: center; gap: 0.7rem; font-size: 0.9rem; font-weight: 700; cursor: pointer; }
.switch input { width: 1.15rem; height: 1.15rem; accent-color: var(--accent); }

/* Résultats */
.results__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.2rem; }
.results__count { font-family: var(--font-display); font-size: clamp(1.3rem, 2.5vw, 1.8rem); font-weight: 700; letter-spacing: -0.03em; }
.results__count span { color: var(--muted); font-weight: 600; }
.results__mode { margin-bottom: 1.4rem; border-left: 2px solid var(--accent); padding: 0.2rem 0 0.2rem 0.9rem; font-size: 0.9rem; color: var(--muted); }
.results__mode strong { color: var(--text); }
.results__grid { display: grid; gap: 1.4rem; transition: opacity 250ms ease; }
.results__grid.is-refreshing { opacity: 0.55; }
@media (min-width: 640px) { .results__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1280px) { .results__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.results__more { display: flex; justify-content: center; margin-top: 2.5rem; }

/* États */
.state { display: grid; justify-items: center; gap: 0.8rem; border: 1px dashed var(--line-strong); border-radius: 24px; padding: 4rem 1.5rem; text-align: center; color: var(--muted); }
.state__title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 700; color: var(--text); }
.state__actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.7rem; margin-top: 0.6rem; }
.state--error { border-style: solid; }

.skeleton-card { display: grid; gap: 0.8rem; border: 1px solid var(--line); border-radius: 24px; padding-bottom: 1.3rem; overflow: hidden; }
.skeleton-card > span { height: 0.9rem; margin: 0 1.3rem; border-radius: 6px; }
.skeleton-card > span:nth-child(3) { width: 60%; }
.skeleton-card > span:nth-child(4) { width: 40%; }
.skeleton-card__media { height: auto !important; aspect-ratio: 16 / 11; margin: 0 !important; border-radius: 0 !important; }
.skeleton-card > span { background: linear-gradient(100deg, var(--surface) 30%, var(--line) 50%, var(--surface) 70%) 0 0 / 300% 100%; animation: skeleton 1.4s ease-in-out infinite; }
@keyframes skeleton { to { background-position: -150% 0; } }

@media (prefers-reduced-motion: reduce) {
  .skeleton-card > span { animation: none; }
  .filters__chevron, .results__grid { transition: none; }
}
</style>
