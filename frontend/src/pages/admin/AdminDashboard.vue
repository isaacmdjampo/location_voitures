<template>
  <section class="adm tdb" data-motion="manual">
    <header class="adm-tete">
      <div>
        <p class="adm-kicker tdb__date">{{ dateDuJour }}</p>
        <h1 class="adm-tete__titre">{{ salutation }}<span v-if="auth.user?.prenom">, {{ auth.user.prenom }}</span>.</h1>
      </div>
      <form class="adm-recherche" role="search" @submit.prevent="rechercher">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
        <label for="tdb-q" class="sr-only">Rechercher une réservation</label>
        <input id="tdb-q" v-model="q" type="search" placeholder="Référence, client, téléphone, plaque…" autocomplete="off" />
      </form>
    </header>

    <p v-if="erreur" class="form-alert form-alert--error" role="alert">
      {{ erreur }} <button type="button" class="form-link" @click="charger()">Réessayer</button>
    </p>

    <!-- Chargement -->
    <div v-if="!d && !erreur" class="tdb__chargement" aria-label="Chargement du tableau de bord" aria-busy="true">
      <span v-for="i in 4" :key="i" class="adm-squelette tdb__sq-kpi"></span>
      <span class="adm-squelette tdb__sq-large"></span>
      <span class="adm-squelette tdb__sq-large"></span>
    </div>

    <template v-if="d">
      <!-- Chiffres clés -->
      <div class="kpis">
        <article v-for="(k, i) in kpis" :key="k.cle" class="kpi" :style="{ '--i': i }">
          <p class="adm-kicker">{{ k.libelle }}</p>
          <p class="kpi__valeur">{{ k.valeur }}</p>
          <p class="kpi__bas">
            <span v-if="k.variation !== null" class="kpi__var" :class="k.variation >= 0 ? 'is-hausse' : 'is-baisse'">
              <span aria-hidden="true">{{ k.variation >= 0 ? "↗" : "↘" }}</span>
              {{ k.variation >= 0 ? "+" : "−" }}{{ Math.abs(k.variation) }} %
              <span class="sr-only">{{ k.variation >= 0 ? "de hausse" : "de baisse" }}</span>
            </span>
            <span>{{ k.legende }}</span>
          </p>
          <router-link v-if="k.lien" :to="k.lien" class="kpi__lien" :aria-label="`${k.libelle} : voir la liste`"></router-link>
        </article>
      </div>

      <!-- La journée au comptoir -->
      <section class="adm-carte jour" aria-labelledby="tdb-jour">
        <div class="adm-carte__tete">
          <h2 id="tdb-jour" class="adm-carte__titre">Aujourd'hui au comptoir</h2>
          <router-link :to="{ name: 'AdminReservations', query: { vue: 'departs_du_jour' } }" class="adm-lien">Tout voir →</router-link>
        </div>
        <div class="jour__colonnes">
          <div v-for="col in colonnes" :key="col.cle" class="jour__col" :class="`jour__col--${col.cle}`">
            <h3 class="jour__titre">
              <span class="jour__icone" aria-hidden="true">{{ col.icone }}</span>{{ col.titre }}
              <span class="jour__nb">{{ col.liste.length }}</span>
            </h3>
            <ul v-if="col.liste.length" class="jour__liste">
              <li v-for="r in col.liste" :key="r.reference">
                <router-link :to="{ name: 'AdminReservation', params: { reference: r.reference } }" class="jour__item">
                  <span class="jour__heure">{{ heure(col.cle === "departs" ? r.debut : r.fin) }}</span>
                  <span class="jour__qui">
                    <strong>{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</strong>
                    <span>{{ r.vehicule?.nom }} · {{ r.vehicule_admin?.immatriculation }}</span>
                  </span>
                  <span class="pastille" :class="`pastille--${etatAdmin(r).ton}`">{{ etatAdmin(r).texte }}</span>
                </router-link>
              </li>
            </ul>
            <p v-else class="adm-vide">{{ col.vide }}</p>
          </div>
        </div>
      </section>

      <div class="tdb__grille">
        <!-- Revenus -->
        <section class="adm-carte revenus" aria-labelledby="tdb-revenus">
          <div class="adm-carte__tete">
            <div>
              <h2 id="tdb-revenus" class="adm-carte__titre">Revenus encaissés</h2>
              <p class="tdb__sous">30 derniers jours, remboursements déduits</p>
            </div>
            <p class="revenus__total">{{ formatPrix(totalSerie) }}</p>
          </div>
          <GraphiqueRevenus :serie="d.serie" />
        </section>

        <!-- Flotte -->
        <section class="adm-carte flotte" aria-labelledby="tdb-flotte">
          <div class="adm-carte__tete">
            <h2 id="tdb-flotte" class="adm-carte__titre">Flotte aujourd'hui</h2>
            <router-link to="/admin/cars" class="adm-lien">Véhicules →</router-link>
          </div>
          <p class="flotte__taux"><strong>{{ d.flotte.taux_occupation }} %</strong> <span>des {{ d.flotte.total }} véhicules sont sur la route</span></p>
          <div class="flotte__barre" role="img" :aria-label="resumeFlotte">
            <span v-for="s in segments" :key="s.cle" class="flotte__seg" :class="`flotte__seg--${s.cle}`" :style="{ flexGrow: s.valeur }" :title="`${s.libelle} : ${s.valeur}`"></span>
          </div>
          <ul class="flotte__legende">
            <li v-for="s in tousSegments" :key="s.cle">
              <span class="flotte__puce" :class="`flotte__seg--${s.cle}`" aria-hidden="true"></span>
              <span>{{ s.libelle }}</span>
              <strong>{{ s.valeur }}</strong>
            </li>
          </ul>
        </section>

        <!-- Véhicules qui rapportent le plus -->
        <section class="adm-carte top" aria-labelledby="tdb-top">
          <div class="adm-carte__tete">
            <h2 id="tdb-top" class="adm-carte__titre">Véhicules les plus rentables</h2>
            <p class="tdb__sous">90 jours</p>
          </div>
          <ol v-if="d.top_vehicules.length" class="top__liste">
            <li v-for="(v, i) in d.top_vehicules" :key="v.nom" class="top__item" :style="{ '--i': i }">
              <span class="top__photo"><img v-if="v.photo" :src="v.photo" alt="" loading="lazy" decoding="async" /></span>
              <span class="top__corps">
                <span class="top__ligne"><strong>{{ v.nom }}</strong><span>{{ formatPrix(v.revenus) }}</span></span>
                <span class="top__piste" aria-hidden="true"><span class="top__barre" :style="{ '--f': v.revenus / maxTop }"></span></span>
                <span class="top__info">{{ v.locations }} location{{ v.locations > 1 ? "s" : "" }} · {{ v.jours }} jour{{ v.jours > 1 ? "s" : "" }}</span>
              </span>
            </li>
          </ol>
          <p v-else class="adm-vide">Pas encore de location sur la période.</p>
        </section>

        <!-- Dernières réservations -->
        <section class="adm-carte dern" aria-labelledby="tdb-dern">
          <div class="adm-carte__tete">
            <h2 id="tdb-dern" class="adm-carte__titre">Dernières réservations</h2>
            <router-link :to="{ name: 'AdminReservations', query: { tri: '-cree' } }" class="adm-lien">Toutes →</router-link>
          </div>
          <ul class="dern__liste">
            <li v-for="r in d.dernieres" :key="r.reference">
              <router-link :to="{ name: 'AdminReservation', params: { reference: r.reference } }" class="dern__item">
                <span class="dern__qui">
                  <strong>{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</strong>
                  <span>{{ r.reference }} · {{ r.vehicule?.nom }}</span>
                </span>
                <span class="dern__droite">
                  <span class="dern__prix">{{ formatPrix(r.total) }}</span>
                  <span class="pastille" :class="`pastille--${etatAdmin(r).ton}`">{{ etatAdmin(r).texte }}</span>
                </span>
              </router-link>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { admin, etatAdmin } from "../../api/admin";
import GraphiqueRevenus from "../../components/admin/GraphiqueRevenus.vue";
import "../../components/admin/admin.css";
import { useAuthStore } from "../../stores/auth";
import { formatNombre, formatPrix } from "../../utils/format";

const auth = useAuthStore();
const router = useRouter();
const d = ref(null);
const erreur = ref("");
const q = ref("");
let minuterie = null;

const maintenant = new Date();
const dateDuJour = maintenant.toLocaleDateString("fr-FR", { timeZone: "Africa/Abidjan", weekday: "long", day: "numeric", month: "long" });
const salutation = Number(maintenant.toLocaleTimeString("en-GB", { timeZone: "Africa/Abidjan", hour: "2-digit", hourCycle: "h23" })) >= 18 ? "Bonsoir" : "Bonjour";

const heure = (iso) => new Date(iso).toLocaleTimeString("fr-FR", { timeZone: "Africa/Abidjan", hour: "2-digit", minute: "2-digit" });
const variation = (actuel, avant) => (avant ? Math.round(((actuel - avant) / avant) * 100) : null);

const kpis = computed(() => {
  const c = d.value.chiffres;
  return [
    { cle: "revenus", libelle: "Revenus du mois", valeur: formatPrix(c.revenus_mois), variation: variation(c.revenus_mois, c.revenus_mois_precedent), legende: "vs même période du mois dernier" },
    { cle: "resas", libelle: "Réservations du mois", valeur: formatNombre(c.reservations_mois), variation: variation(c.reservations_mois, c.reservations_mois_precedent), legende: `${c.annulations_mois} annulation${c.annulations_mois > 1 ? "s" : ""}`, lien: { name: "AdminReservations", query: { tri: "-cree" } } },
    { cle: "panier", libelle: "Panier moyen", valeur: formatPrix(c.panier_moyen), variation: null, legende: "par réservation payée ce mois-ci" },
    { cle: "encaisser", libelle: "En attente de paiement", valeur: formatPrix(c.a_encaisser.montant), variation: null, legende: `${c.a_encaisser.nombre} réservation${c.a_encaisser.nombre > 1 ? "s" : ""} à encaisser`, lien: { name: "AdminReservations", query: { vue: "a_payer" } } },
  ];
});

const colonnes = computed(() => [
  { cle: "departs", titre: "Départs", icone: "↗", liste: d.value.aujourdhui.departs, vide: "Aucun départ prévu aujourd'hui." },
  { cle: "retours", titre: "Retours", icone: "↙", liste: d.value.aujourdhui.retours, vide: "Aucun retour attendu aujourd'hui." },
  { cle: "retards", titre: "En retard", icone: "!", liste: d.value.aujourdhui.retards, vide: "Aucun retard : tout est à l'heure." },
]);

const totalSerie = computed(() => d.value.serie.reduce((s, p) => s + p.revenus, 0));

const tousSegments = computed(() => {
  const f = d.value.flotte;
  return [
    { cle: "loues", libelle: "En location", valeur: f.loues },
    { cle: "reserves", libelle: "Réservés (départ du jour)", valeur: f.reserves },
    { cle: "maintenance", libelle: "Indisponibles", valeur: f.maintenance },
    { cle: "disponibles", libelle: "Disponibles", valeur: f.disponibles },
  ];
});
const segments = computed(() => tousSegments.value.filter((s) => s.valeur > 0));
const resumeFlotte = computed(() => `Flotte : ${tousSegments.value.map((s) => `${s.libelle.toLowerCase()} ${s.valeur}`).join(", ")}.`);
const maxTop = computed(() => Math.max(1, ...d.value.top_vehicules.map((v) => v.revenus)));

async function charger() {
  erreur.value = "";
  try {
    d.value = await admin.tableauDeBord();
  } catch (e) {
    if (!d.value) erreur.value = e.message || "Le tableau de bord n'a pas pu être chargé.";
  }
}

function rechercher() {
  const texte = q.value.trim();
  router.push({ name: "AdminReservations", query: texte ? { q: texte } : {} });
}

// Rafraîchit les chiffres toutes les 2 minutes tant que l'onglet est visible.
function rafraichir() {
  if (document.visibilityState === "visible") charger();
}

onMounted(() => {
  charger();
  minuterie = setInterval(rafraichir, 120000);
  document.addEventListener("visibilitychange", rafraichir);
});
onBeforeUnmount(() => {
  clearInterval(minuterie);
  document.removeEventListener("visibilitychange", rafraichir);
});
</script>

<style scoped>
.tdb__date::first-letter { text-transform: uppercase; }
.tdb__sous { margin-top: 0.2rem; color: var(--muted); font-size: 0.82rem; }
.tdb__chargement { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
.tdb__sq-kpi { height: 132px; }
.tdb__sq-large { grid-column: 1 / -1; height: 260px; }

/* Chiffres clés */
.kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
.kpi { position: relative; display: grid; align-content: start; gap: 0.55rem; padding: 1.2rem 1.3rem; border: 1px solid var(--line); border-radius: 22px; background: var(--surface); animation: tdb-entree 600ms calc(var(--i) * 70ms) var(--ease-out) both; transition: border-color 250ms ease; }
.kpi:has(.kpi__lien):hover { border-color: var(--accent); }
.kpi__valeur { font-family: var(--font-display); font-size: clamp(1.4rem, 2.2vw, 1.9rem); line-height: 1.05; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; }
.kpi__bas { display: flex; flex-wrap: wrap; align-items: center; gap: 0.3rem 0.6rem; color: var(--muted); font-size: 0.8rem; }
.kpi__var { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.1rem 0.5rem; border-radius: 999px; font-weight: 800; }
.kpi__var.is-hausse { background: color-mix(in oklch, oklch(0.7 0.16 150) 16%, transparent); color: oklch(0.74 0.15 150); }
.kpi__var.is-baisse { background: color-mix(in oklch, oklch(0.65 0.19 25) 14%, transparent); color: oklch(0.72 0.16 25); }
:root[data-theme="light"] .kpi__var.is-hausse { color: oklch(0.45 0.14 150); }
:root[data-theme="light"] .kpi__var.is-baisse { color: oklch(0.5 0.19 25); }
.kpi__lien { position: absolute; inset: 0; border-radius: inherit; }
.kpi__lien:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 2px; }
@keyframes tdb-entree { from { opacity: 0; transform: translateY(14px); } }

/* Aujourd'hui */
.jour__colonnes { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
.jour__col { display: grid; align-content: start; gap: 0.6rem; min-width: 0; }
.jour__titre { display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; font-weight: 800; }
.jour__icone { display: grid; width: 26px; height: 26px; place-items: center; border-radius: 8px; background: var(--surface-2); font-size: 0.85rem; }
.jour__col--retards .jour__icone { background: color-mix(in oklch, oklch(0.65 0.19 25) 18%, transparent); color: oklch(0.72 0.17 25); }
.jour__nb { margin-left: auto; color: var(--muted); font-variant-numeric: tabular-nums; }
.jour__liste { display: grid; gap: 0.4rem; }
.jour__item { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 0.3rem 0.8rem; padding: 0.7rem 0.8rem; border: 1px solid var(--line); border-radius: 14px; transition: border-color 200ms ease, background-color 200ms ease; }
.jour__item:hover { border-color: var(--line-strong); background: var(--surface-2); }
.jour__item .pastille { grid-column: 2; justify-self: start; }
.jour__heure { grid-row: span 2; align-self: start; padding-top: 0.1rem; font-family: var(--font-display); font-size: 1rem; font-variant-numeric: tabular-nums; }
.jour__qui { display: grid; min-width: 0; }
.jour__qui strong { overflow: hidden; font-size: 0.92rem; text-overflow: ellipsis; white-space: nowrap; }
.jour__qui span { overflow: hidden; color: var(--muted); font-size: 0.8rem; text-overflow: ellipsis; white-space: nowrap; }

/* Grille du bas */
.tdb__grille { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 1rem; }
.revenus__total { font-family: var(--font-display); font-size: 1.4rem; font-variant-numeric: tabular-nums; }

/* Flotte : barre segmentée 100 % + légende chiffrée */
.flotte__taux { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.5rem; color: var(--muted); font-size: 0.88rem; }
.flotte__taux strong { font-family: var(--font-display); font-size: 2rem; color: var(--text); }
.flotte__barre { display: flex; gap: 2px; height: 18px; }
.flotte__seg { flex-basis: 0; min-width: 6px; transform-origin: left; animation: tdb-barre 900ms 200ms var(--ease-out) both; }
.flotte__seg:first-child { border-radius: 4px 0 0 4px; }
.flotte__seg:last-child { border-radius: 0 4px 4px 0; }
.flotte__seg:only-child { border-radius: 4px; }
@keyframes tdb-barre { from { transform: scaleX(0); } }
.flotte__legende { display: grid; gap: 0.55rem; }
.flotte__legende li { display: flex; align-items: center; gap: 0.6rem; font-size: 0.9rem; }
.flotte__legende strong { margin-left: auto; font-variant-numeric: tabular-nums; }
.flotte__puce { width: 10px; height: 10px; border-radius: 3px; }
/* Palette catégorielle validée (clair / sombre) */
.flotte__seg--loues { background: #338ced; }
.flotte__seg--reserves { background: #e76624; }
.flotte__seg--maintenance { background: #00a888; }
.flotte__seg--disponibles { background: #d28e05; }
:root[data-theme="light"] .flotte__seg--loues { background: #257de0; }
:root[data-theme="light"] .flotte__seg--reserves { background: #f47230; }
:root[data-theme="light"] .flotte__seg--maintenance { background: #00b894; }
:root[data-theme="light"] .flotte__seg--disponibles { background: #f2a600; }

/* Top véhicules : barres proportionnelles */
.top__liste { display: grid; gap: 0.9rem; }
.top__item { display: grid; grid-template-columns: 64px minmax(0, 1fr); align-items: center; gap: 0.9rem; }
.top__photo { aspect-ratio: 4 / 3; overflow: hidden; border-radius: 10px; background: var(--surface-2); }
.top__photo img { width: 100%; height: 100%; object-fit: cover; }
.top__corps { display: grid; gap: 0.35rem; min-width: 0; }
.top__ligne { display: flex; justify-content: space-between; gap: 0.8rem; font-size: 0.9rem; }
.top__ligne strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.top__ligne span { flex: none; font-variant-numeric: tabular-nums; }
.top__piste { height: 6px; }
.top__barre { display: block; width: calc(var(--f) * 100%); height: 100%; border-radius: 0 4px 4px 0; background: var(--accent); transform-origin: left; animation: tdb-barre 900ms calc(300ms + var(--i) * 80ms) var(--ease-out) both; }
.top__info { color: var(--muted); font-size: 0.78rem; }

/* Dernières réservations */
.dern__liste { display: grid; }
.dern__liste li + li { border-top: 1px solid var(--line); }
.dern__item { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.7rem 0.4rem; border-radius: 10px; transition: background-color 200ms ease; }
.dern__item:hover { background: var(--surface-2); }
.dern__qui { display: grid; min-width: 0; }
.dern__qui strong { overflow: hidden; font-size: 0.92rem; text-overflow: ellipsis; white-space: nowrap; }
.dern__qui span { overflow: hidden; color: var(--muted); font-size: 0.8rem; text-overflow: ellipsis; white-space: nowrap; }
.dern__droite { display: grid; flex: none; justify-items: end; gap: 0.25rem; }
.dern__prix { font-size: 0.9rem; font-weight: 700; font-variant-numeric: tabular-nums; }

@media (max-width: 1180px) {
  .kpis, .tdb__chargement { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .tdb__grille { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 860px) {
  .jour__colonnes { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 520px) {
  .kpis { grid-template-columns: minmax(0, 1fr); gap: 0.7rem; }
  .kpi { padding: 1rem 1.1rem; }
  .adm-recherche { min-width: 100%; }
}
@media (prefers-reduced-motion: reduce) {
  .kpi, .flotte__seg, .top__barre { animation: none; }
}
</style>
