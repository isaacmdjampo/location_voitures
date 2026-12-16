<template>
  <section class="adm liste" data-motion="manual">
    <header class="adm-tete">
      <div>
        <p class="adm-kicker">Gestion</p>
        <h1 class="adm-tete__titre">Réservations</h1>
      </div>
      <form class="adm-recherche" role="search" @submit.prevent="appliquer({ q: texte })">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
        <label for="liste-q" class="sr-only">Rechercher une réservation</label>
        <input id="liste-q" v-model="texte" type="search" placeholder="Référence, client, téléphone, plaque…" autocomplete="off" @input="saisie" />
      </form>
    </header>

    <!-- Vues rapides -->
    <nav class="vues" aria-label="Vues rapides">
      <router-link
        v-for="v in VUES"
        :key="v.cle"
        :to="{ query: { ...nettoyer({ ...route.query, vue: v.cle === 'toutes' ? undefined : v.cle, page: undefined }) } }"
        class="vue"
        :class="{ 'is-actif': filtres.vue === v.cle, 'vue--alerte': v.cle === 'en_retard' && compteurs.en_retard }"
        :aria-current="filtres.vue === v.cle ? 'true' : undefined"
      >
        {{ v.libelle }}<span v-if="compteurs[v.cle] !== undefined" class="vue__nb">{{ compteurs[v.cle] }}</span>
      </router-link>
    </nav>

    <!-- Filtres (repliés derrière un bouton sur mobile) -->
    <button type="button" class="adm-btn filtres__ouvrir" :aria-expanded="filtresOuverts" aria-controls="liste-filtres" @click="filtresOuverts = !filtresOuverts">
      Filtres<span v-if="nbFiltres" class="vue__nb">{{ nbFiltres }}</span>
      <span aria-hidden="true">{{ filtresOuverts ? "▴" : "▾" }}</span>
    </button>
    <div id="liste-filtres" class="filtres" :class="{ 'is-ouvert': filtresOuverts }">
      <label class="filtre">
        <span>Agence</span>
        <select :value="filtres.agence" @change="appliquer({ agence: $event.target.value })">
          <option value="">Toutes</option>
          <option v-for="a in agences" :key="a.id" :value="String(a.id)">{{ a.nom }}</option>
        </select>
      </label>
      <label class="filtre">
        <span>Type</span>
        <select :value="filtres.mode" @change="appliquer({ mode: $event.target.value })">
          <option value="">Tous</option>
          <option value="reservation">Réservation</option>
          <option value="location">Location immédiate</option>
        </select>
      </label>
      <label class="filtre">
        <span>Du</span>
        <input type="date" :value="filtres.du" @change="appliquer({ du: $event.target.value })" />
      </label>
      <label class="filtre">
        <span>Au</span>
        <input type="date" :value="filtres.au" :min="filtres.du || undefined" @change="appliquer({ au: $event.target.value })" />
      </label>
      <label class="filtre">
        <span>Trier par</span>
        <select :value="filtres.tri" @change="appliquer({ tri: $event.target.value })">
          <option value="">Pertinence</option>
          <option value="debut">Départ le plus proche</option>
          <option value="-debut">Départ le plus lointain</option>
          <option value="-cree">Plus récentes</option>
          <option value="-total">Montant décroissant</option>
        </select>
      </label>
      <button v-if="filtresActifs" type="button" class="adm-btn filtres__raz" @click="reinitialiser">Effacer les filtres</button>
    </div>

    <p class="liste__resume" aria-live="polite">
      <template v-if="meta">{{ meta.total }} réservation{{ meta.total > 1 ? "s" : "" }}<template v-if="meta.pages > 1"> · page {{ meta.page }} sur {{ meta.pages }}</template></template>
    </p>

    <p v-if="erreur" class="form-alert form-alert--error" role="alert">
      {{ erreur }} <button type="button" class="form-link" @click="charger()">Réessayer</button>
    </p>

    <div class="liste__corps" :class="{ 'is-chargement': chargement && liste.length }" :aria-busy="chargement">
      <div v-if="chargement && !liste.length" class="liste__squelette" aria-label="Chargement">
        <span v-for="i in 6" :key="i" class="adm-squelette"></span>
      </div>

      <div v-else-if="!liste.length && !erreur" class="adm-vide liste__vide">
        <p><strong>Aucune réservation ne correspond.</strong></p>
        <p>Essayez une autre vue ou effacez les filtres.</p>
      </div>

      <template v-else>
        <!-- Bureau : tableau -->
        <table class="tableau">
          <thead>
            <tr>
              <th scope="col">Référence</th>
              <th scope="col">Client</th>
              <th scope="col">Véhicule</th>
              <th scope="col">Départ → retour</th>
              <th scope="col" class="tableau__num">Montant</th>
              <th scope="col">État</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in liste" :key="r.reference" @click="ouvrir(r, $event)">
              <td>
                <router-link :to="lien(r)" class="tableau__ref">{{ r.reference }}</router-link>
                <span class="tableau__sec">{{ r.mode === "location" ? "Location" : "Réservation" }}<template v-if="r.avec_chauffeur"> · chauffeur</template></span>
              </td>
              <td>
                <span class="tableau__pri">{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</span>
                <span class="tableau__sec">{{ r.conducteur.telephone }}</span>
              </td>
              <td>
                <span class="tableau__pri">{{ r.vehicule?.nom }}</span>
                <span class="tableau__sec">{{ r.vehicule_admin?.immatriculation }}</span>
              </td>
              <td>
                <span class="tableau__pri">{{ dateHeure(r.debut) }}</span>
                <span class="tableau__sec">→ {{ dateHeure(r.fin) }} · {{ r.nb_jours }} j</span>
              </td>
              <td class="tableau__num">
                <span class="tableau__pri">{{ formatPrix(r.total) }}</span>
                <span class="tableau__sec">{{ libellePaiement(r) }}</span>
              </td>
              <td><span class="pastille" :class="`pastille--${etatAdmin(r).ton}`">{{ etatAdmin(r).texte }}</span></td>
            </tr>
          </tbody>
        </table>

        <!-- Mobile : cartes -->
        <ul class="cartes">
          <li v-for="r in liste" :key="r.reference">
            <router-link :to="lien(r)" class="carte">
              <span class="carte__haut">
                <span class="carte__ref">{{ r.reference }}</span>
                <span class="pastille" :class="`pastille--${etatAdmin(r).ton}`">{{ etatAdmin(r).texte }}</span>
              </span>
              <strong class="carte__nom">{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</strong>
              <span class="carte__sec">{{ r.vehicule?.nom }} · {{ r.vehicule_admin?.immatriculation }}</span>
              <span class="carte__bas">
                <span>{{ dateHeure(r.debut) }}</span>
                <strong>{{ formatPrix(r.total) }}</strong>
              </span>
            </router-link>
          </li>
        </ul>
      </template>
    </div>

    <nav v-if="meta && meta.pages > 1" class="pages" aria-label="Pagination">
      <router-link v-if="meta.page > 1" :to="{ query: nettoyer({ ...route.query, page: meta.page - 1 > 1 ? meta.page - 1 : undefined }) }" class="adm-btn">← Précédentes</router-link>
      <span class="pages__num">{{ meta.page }} / {{ meta.pages }}</span>
      <router-link v-if="meta.page < meta.pages" :to="{ query: nettoyer({ ...route.query, page: meta.page + 1 }) }" class="adm-btn">Suivantes →</router-link>
    </nav>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { admin, etatAdmin } from "../../api/admin";
import { referentiel } from "../../api/catalogue";
import "../../components/admin/admin.css";
import { dateHeure, formatPrix } from "../../utils/format";

const VUES = [
  { cle: "toutes", libelle: "Toutes" },
  { cle: "a_payer", libelle: "À encaisser" },
  { cle: "departs_du_jour", libelle: "Départs du jour" },
  { cle: "retours_du_jour", libelle: "Retours du jour" },
  { cle: "en_retard", libelle: "En retard" },
  { cle: "en_cours", libelle: "En cours" },
  { cle: "a_venir", libelle: "À venir" },
  { cle: "terminees", libelle: "Terminées" },
  { cle: "annulees", libelle: "Annulées" },
];

const route = useRoute();
const router = useRouter();

const liste = ref([]);
const meta = ref(null);
const compteurs = ref({});
const agences = ref([]);
const chargement = ref(false);
const erreur = ref("");
const texte = ref(String(route.query.q || ""));
let requete = null;
let delai = null;

/** Les filtres viennent toujours de l'URL : un lien partagé ou le bouton Retour retrouvent la même liste. */
const filtres = computed(() => ({
  vue: String(route.query.vue || "toutes"),
  q: String(route.query.q || ""),
  agence: String(route.query.agence || ""),
  mode: String(route.query.mode || ""),
  du: String(route.query.du || ""),
  au: String(route.query.au || ""),
  tri: String(route.query.tri || ""),
  page: Number(route.query.page || 1),
}));
const filtresActifs = computed(() => ["q", "agence", "mode", "du", "au", "tri"].some((k) => filtres.value[k]));
const nbFiltres = computed(() => ["agence", "mode", "du", "au", "tri"].filter((k) => filtres.value[k]).length);
const filtresOuverts = ref(false);

const nettoyer = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== undefined && v !== null && v !== ""));
const lien = (r) => ({ name: "AdminReservation", params: { reference: r.reference } });

function appliquer(changements) {
  router.replace({ query: nettoyer({ ...route.query, ...changements, page: undefined }) });
}

function reinitialiser() {
  texte.value = "";
  router.replace({ query: nettoyer({ vue: route.query.vue }) });
}

// Recherche pendant la frappe, sans surcharger l'API
function saisie() {
  clearTimeout(delai);
  delai = setTimeout(() => appliquer({ q: texte.value.trim() }), 350);
}

function libellePaiement(r) {
  return { paye: "Payé", non_paye: "Non payé", rembourse: "Remboursé", partiellement_rembourse: "Remb. partiel" }[r.statut_paiement] || r.statut_paiement;
}

// Toute la ligne est cliquable, sans gêner la sélection de texte ni le clic du lien lui-même
function ouvrir(r, e) {
  if (e.target.closest("a") || window.getSelection()?.toString()) return;
  router.push(lien(r));
}

async function charger() {
  requete?.abort();
  const courante = (requete = new AbortController());
  chargement.value = true;
  erreur.value = "";
  try {
    const f = filtres.value;
    const rep = await admin.reservations(nettoyer({ ...f, vue: f.vue === "toutes" ? undefined : f.vue, page: f.page > 1 ? f.page : undefined }), { signal: courante.signal });
    liste.value = rep.data;
    meta.value = rep.meta;
    compteurs.value = rep.compteurs;
  } catch (e) {
    if (e.code === "ERR_CANCELED" || e.name === "CanceledError") return;
    erreur.value = e.message || "La liste n'a pas pu être chargée.";
  } finally {
    if (requete === courante) chargement.value = false;
  }
}

watch(() => route.query, (q, avant) => {
  if (route.name !== "AdminReservations") return;
  if (String(q.q || "") !== texte.value.trim()) texte.value = String(q.q || "");
  if (JSON.stringify(q) !== JSON.stringify(avant)) charger();
});

onMounted(() => {
  charger();
  referentiel.agences().then((a) => (agences.value = a)).catch(() => {});
});
onBeforeUnmount(() => {
  clearTimeout(delai);
  requete?.abort();
});
</script>

<style scoped>
/* Vues rapides */
.vues { display: flex; gap: 0.4rem; margin-inline: -0.2rem; padding: 0.2rem; overflow-x: auto; scrollbar-width: none; }
.vues::-webkit-scrollbar { display: none; }
.vue { display: inline-flex; flex: none; align-items: center; gap: 0.45rem; min-height: 40px; padding: 0 0.95rem; border: 1px solid var(--line); border-radius: 999px; color: var(--muted); font-size: 0.88rem; font-weight: 700; white-space: nowrap; transition: background-color 200ms ease, color 200ms ease, border-color 200ms ease; }
.vue:hover { border-color: var(--line-strong); color: var(--text); }
.vue.is-actif { border-color: var(--accent); background: var(--accent); color: var(--accent-ink); }
.vue:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 2px; }
.vue__nb { min-width: 1.4rem; padding: 0 0.35rem; border-radius: 999px; background: color-mix(in oklch, currentColor 14%, transparent); font-size: 0.76rem; text-align: center; font-variant-numeric: tabular-nums; }
.vue--alerte:not(.is-actif) .vue__nb { background: oklch(0.62 0.2 25); color: white; }

/* Filtres */
.filtres { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.7rem; }
.filtre { display: grid; gap: 0.3rem; min-width: 140px; }
.filtre span { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.filtre select, .filtre input { min-height: 42px; padding: 0 0.8rem; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: var(--text); font: inherit; font-size: 0.9rem; color-scheme: inherit; }
.filtre select:focus-visible, .filtre input:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.filtres__raz { align-self: flex-end; }
.filtres__ouvrir { display: none; justify-self: start; }

.liste__resume { min-height: 1.2em; color: var(--muted); font-size: 0.88rem; }
.liste__corps { transition: opacity 200ms ease; }
.liste__corps.is-chargement { opacity: 0.55; }
.liste__squelette { display: grid; gap: 0.5rem; }
.liste__squelette span { height: 64px; border-radius: 14px; }
.liste__vide { display: grid; gap: 0.3rem; padding: 2rem; }

/* Tableau */
.tableau { width: 100%; border-collapse: separate; border-spacing: 0; overflow: hidden; border: 1px solid var(--line); border-radius: 18px; background: var(--surface); font-size: 0.9rem; }
.tableau th { padding: 0.8rem 1rem; border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 0.68rem; font-weight: 800; letter-spacing: 0.12em; text-align: left; text-transform: uppercase; }
.tableau td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--line); vertical-align: top; }
.tableau tbody tr:last-child td { border-bottom: 0; }
.tableau tbody tr { cursor: pointer; transition: background-color 150ms ease; }
.tableau tbody tr:hover { background: var(--surface-2); }
.tableau__num { text-align: right !important; }
.tableau__ref { font-family: var(--font-display); font-size: 0.85rem; letter-spacing: 0.04em; color: var(--accent-text); }
.tableau__ref:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 2px; border-radius: 4px; }
.tableau__pri { display: block; white-space: nowrap; }
.tableau__sec { display: block; margin-top: 0.15rem; color: var(--muted); font-size: 0.78rem; white-space: nowrap; }
.tableau td:nth-child(2) .tableau__pri, .tableau td:nth-child(3) .tableau__pri { max-width: 200px; overflow: hidden; text-overflow: ellipsis; }

/* Cartes (mobile) */
.cartes { display: none; gap: 0.6rem; }
.carte { display: grid; gap: 0.3rem; padding: 0.9rem 1rem; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
.carte:active { background: var(--surface-2); }
.carte__haut { display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; }
.carte__ref { font-family: var(--font-display); font-size: 0.8rem; letter-spacing: 0.04em; color: var(--accent-text); }
.carte__nom { font-size: 1rem; }
.carte__sec { overflow: hidden; color: var(--muted); font-size: 0.84rem; text-overflow: ellipsis; white-space: nowrap; }
.carte__bas { display: flex; justify-content: space-between; gap: 0.6rem; margin-top: 0.3rem; padding-top: 0.5rem; border-top: 1px solid var(--line); font-size: 0.86rem; }

.pages { display: flex; align-items: center; justify-content: center; gap: 1rem; }
.pages__num { color: var(--muted); font-variant-numeric: tabular-nums; }

@media (max-width: 1100px) {
  .tableau th:nth-child(3), .tableau td:nth-child(3) { display: none; }
}
@media (max-width: 860px) {
  .tableau { display: none; }
  .cartes { display: grid; }
  .filtre { flex: 1 1 140px; min-width: 0; }
  .filtres__ouvrir { display: inline-flex; }
  .filtres:not(.is-ouvert) { display: none; }
}
@media (prefers-reduced-motion: reduce) {
  .liste__corps { transition: none; }
}
</style>
