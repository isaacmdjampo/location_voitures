<template>
  <section class="mes" data-motion="manual">
    <header class="mes__head">
      <router-link :to="{ name: 'MonCompte' }" class="form-link mes__retour">← Mon espace</router-link>
      <p class="eyebrow">Mon espace</p>
      <h1 class="mes__titre">Mes réservations</h1>
    </header>

    <!-- Prochain départ : la réservation confirmée la plus proche -->
    <Transition name="mes-fondu">
      <article v-if="prochaine" class="prochain">
        <div class="prochain__photo">
          <img v-if="prochaine.vehicule?.photo" :src="prochaine.vehicule.photo" alt="" decoding="async" />
        </div>
        <div class="prochain__corps">
          <p class="prochain__quand">
            <span class="prochain__point" aria-hidden="true"></span>
            {{ prochaine.statut === "en_cours" ? `En cours · retour ${quand(prochaine.fin).toLowerCase()}` : `Prochain départ · ${quand(prochaine.debut)}` }}
          </p>
          <h2 class="prochain__nom">{{ prochaine.vehicule?.nom }}</h2>
          <dl class="prochain__infos">
            <div><dt>Départ</dt><dd>{{ dateHeure(prochaine.debut) }}</dd></div>
            <div><dt>Retour</dt><dd>{{ dateHeure(prochaine.fin) }}</dd></div>
            <div><dt>{{ prochaine.livraison ? "Livraison" : "Agence" }}</dt><dd>{{ prochaine.livraison ? prochaine.adresse_livraison : prochaine.agence_depart?.nom }}</dd></div>
          </dl>
          <div class="prochain__actions">
            <router-link :to="{ name: 'MaReservation', params: { reference: prochaine.reference } }" class="btn btn-primary">Voir la réservation <span class="btn-arrow" aria-hidden="true">→</span></router-link>
            <a v-if="!prochaine.livraison && prochaine.agence_depart" :href="itineraire(prochaine.agence_depart)" target="_blank" rel="noopener" class="btn btn-ghost">Itinéraire</a>
          </div>
        </div>
      </article>
    </Transition>

    <!-- Onglets -->
    <div class="onglets" role="tablist" aria-label="Filtrer les réservations" @keydown="clavier">
      <button
        v-for="o in ONGLETS"
        :id="`onglet-${o.cle}`"
        :key="o.cle"
        :ref="(el) => (boutons[o.cle] = el)"
        type="button"
        role="tab"
        class="onglet"
        :class="{ 'is-actif': onglet === o.cle }"
        :aria-selected="onglet === o.cle"
        :tabindex="onglet === o.cle ? 0 : -1"
        aria-controls="liste-reservations"
        @click="choisir(o.cle)"
      >
        {{ o.libelle }}<span v-if="compteurs[o.cle] !== undefined" class="onglet__nb">{{ compteurs[o.cle] }}</span>
      </button>
    </div>

    <div id="liste-reservations" role="tabpanel" :aria-labelledby="`onglet-${onglet}`" class="mes__panneau" :aria-busy="chargement">
      <p v-if="erreur" class="form-alert form-alert--error" role="alert">
        {{ erreur }} <button type="button" class="form-link" @click="charger()">Réessayer</button>
      </p>

      <div v-else-if="chargement && !liste.length" class="mes__squelette" aria-label="Chargement des réservations">
        <span v-for="i in 3" :key="i"></span>
      </div>

      <TransitionGroup v-else-if="liste.length" tag="ul" name="mes-liste" class="mes__liste">
        <li v-for="(r, i) in liste" :key="r.reference" :style="{ '--i': i % 8 }">
          <CarteReservation :r="r" />
        </li>
      </TransitionGroup>

      <div v-else class="vide">
        <p class="vide__titre">{{ VIDES[onglet].titre }}</p>
        <p>{{ VIDES[onglet].texte }}</p>
        <router-link v-if="onglet !== 'annulees'" :to="{ name: 'PageVehicules' }" class="btn btn-primary">Choisir une voiture <span class="btn-arrow" aria-hidden="true">→</span></router-link>
      </div>

      <button v-if="page < pages" type="button" class="btn btn-ghost mes__plus" :disabled="chargement" @click="charger(page + 1)">
        {{ chargement ? "Chargement…" : "Afficher plus" }}
      </button>
    </div>

    <p class="mes__aide">
      Une réservation faite sans compte n'apparaît pas ?
      <template v-if="auth.user && !auth.user.email_verifie">Confirmez votre adresse e-mail : elle sera ajoutée automatiquement.</template>
      <template v-else>Retrouvez-la avec le lien reçu par e-mail, ou <router-link :to="{ name: 'MaReservation' }" class="form-link">demandez à le recevoir à nouveau</router-link>.</template>
    </p>
  </section>
</template>

<script setup>
import { reactive, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { compte } from "../../api/reservations";
import CarteReservation from "../../components/compte/CarteReservation.vue";
import { useAuthStore } from "../../stores/auth";
import { dateHeure, quand } from "../../utils/format";

const ONGLETS = [
  { cle: "a_venir", libelle: "À venir" },
  { cle: "passees", libelle: "Passées" },
  { cle: "annulees", libelle: "Annulées" },
];
const VIDES = {
  a_venir: { titre: "Aucun voyage prévu… pour l'instant.", texte: "Choisissez une voiture : la réservation prend moins de deux minutes." },
  passees: { titre: "Pas encore de location terminée.", texte: "Vos locations passées et leurs reçus apparaîtront ici." },
  annulees: { titre: "Aucune réservation annulée.", texte: "Tant mieux !" },
};

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const onglet = ref(ONGLETS.some((o) => o.cle === route.query.onglet) ? route.query.onglet : "a_venir");
const liste = ref([]);
const compteurs = reactive({});
const prochaine = ref(null);
const page = ref(1);
const pages = ref(1);
const chargement = ref(false);
const erreur = ref("");
const boutons = {};
let demande = 0;

async function charger(nouvellePage = 1) {
  const numero = ++demande; // une réponse lente d'un ancien onglet ne doit pas écraser le nouvel onglet
  chargement.value = true;
  erreur.value = "";
  try {
    const rep = await compte.reservations(onglet.value, nouvellePage);
    if (numero !== demande) return;
    liste.value = nouvellePage === 1 ? rep.data : [...liste.value, ...rep.data];
    Object.assign(compteurs, rep.compteurs);
    prochaine.value = rep.prochaine;
    page.value = rep.meta.page;
    pages.value = rep.meta.pages;
  } catch (e) {
    if (numero === demande) erreur.value = e.message || "Impossible de charger vos réservations.";
  } finally {
    if (numero === demande) chargement.value = false;
  }
}

function choisir(cle) {
  if (cle === onglet.value) return;
  onglet.value = cle;
  liste.value = [];
  router.replace({ query: cle === "a_venir" ? {} : { onglet: cle } });
}

/** Flèches gauche/droite, Début/Fin : navigation au clavier entre les onglets (motif ARIA « tabs »). */
function clavier(e) {
  const i = ONGLETS.findIndex((o) => o.cle === onglet.value);
  const cible = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: ONGLETS.length - 1 }[e.key];
  if (cible === undefined) return;
  e.preventDefault();
  const suivant = ONGLETS[(cible + ONGLETS.length) % ONGLETS.length].cle;
  choisir(suivant);
  boutons[suivant]?.focus();
}

const itineraire = (a) => (a.latitude ? `https://www.google.com/maps/dir/?api=1&destination=${a.latitude},${a.longitude}` : `https://www.google.com/maps/search/${encodeURIComponent(`${a.nom} ${a.adresse} Abidjan`)}`);

watch(onglet, () => charger(), { immediate: true });
</script>

<style scoped>
.mes { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.8rem; width: min(1080px, 100% - 2 * var(--gutter)); margin: 0 auto; padding: clamp(7rem, 12vw, 9rem) 0 6rem; }
.mes__head { display: grid; justify-items: start; gap: 0.6rem; }
.mes__retour { font-size: 0.9rem; }
.mes__titre { font-size: clamp(2.2rem, 6vw, 4rem); line-height: 1; letter-spacing: -0.03em; }

/* Prochain départ */
.prochain { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); overflow: hidden; border: 1px solid var(--line); border-radius: 28px; background: var(--surface); }
.prochain__photo { min-height: 260px; background: var(--surface-2); }
.prochain__photo img { width: 100%; height: 100%; object-fit: cover; }
.prochain__corps { display: grid; align-content: center; gap: 1rem; padding: clamp(1.4rem, 3.5vw, 2.4rem); }
.prochain__quand { display: flex; align-items: center; gap: 0.6rem; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--accent-text); }
.prochain__point { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); box-shadow: 0 0 0 0 color-mix(in oklch, var(--accent) 60%, transparent); animation: pouls 2s ease-out infinite; }
@keyframes pouls { to { box-shadow: 0 0 0 10px transparent; } }
.prochain__nom { font-size: clamp(1.6rem, 3.5vw, 2.4rem); line-height: 1.05; }
.prochain__infos { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.8rem 1.2rem; }
.prochain__infos dt { font-size: 0.7rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.prochain__infos dd { margin-top: 0.2rem; font-size: 0.95rem; }
.prochain__actions { display: flex; flex-wrap: wrap; gap: 0.7rem; }

/* Onglets */
.onglets { display: flex; gap: 0.4rem; width: max-content; max-width: 100%; padding: 0.35rem; overflow-x: auto; border: 1px solid var(--line); border-radius: 999px; background: var(--surface); }
.onglet { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 44px; padding: 0 1.1rem; border-radius: 999px; font-weight: 700; color: var(--muted); white-space: nowrap; transition: background-color 250ms ease, color 250ms ease; }
.onglet:hover { color: var(--text); }
.onglet.is-actif { background: var(--accent); color: var(--accent-ink); }
.onglet:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 2px; }
.onglet__nb { min-width: 1.5rem; padding: 0.05rem 0.4rem; border-radius: 999px; background: color-mix(in oklch, currentColor 14%, transparent); font-size: 0.78rem; text-align: center; }

.mes__panneau { display: grid; gap: 1rem; min-height: 200px; align-content: start; }
.mes__liste { display: grid; gap: 0.8rem; }
.mes__liste li { animation: mes-entree 500ms calc(var(--i) * 60ms) var(--ease-out) both; }
@keyframes mes-entree { from { opacity: 0; transform: translateY(14px); } }
.mes__plus { justify-self: center; }

.mes__squelette { display: grid; gap: 0.8rem; }
.mes__squelette span { height: 118px; border-radius: 20px; background: linear-gradient(90deg, var(--surface), var(--surface-2), var(--surface)); background-size: 200% 100%; animation: mes-shimmer 1.2s linear infinite; }
@keyframes mes-shimmer { to { background-position: -200% 0; } }

.vide { display: grid; justify-items: start; gap: 0.7rem; padding: clamp(1.6rem, 4vw, 2.6rem); border: 1px dashed var(--line); border-radius: 24px; color: var(--muted); }
.vide__titre { font-family: var(--font-display); font-size: 1.3rem; color: var(--text); }

.mes__aide { color: var(--muted); font-size: 0.92rem; }

.mes-fondu-enter-active { transition: opacity 500ms ease, transform 500ms var(--ease-out); }
.mes-fondu-enter-from { opacity: 0; transform: translateY(16px); }

@media (max-width: 760px) {
  .prochain { grid-template-columns: 1fr; }
  .prochain__photo { min-height: 0; aspect-ratio: 16 / 9; }
  .onglets { width: 100%; }
  .onglet { flex: 1; justify-content: center; gap: 0.35rem; padding: 0 0.5rem; font-size: 0.9rem; }
}
@media (prefers-reduced-motion: reduce) {
  .mes__liste li, .mes__squelette span, .prochain__point { animation: none; }
  .mes-fondu-enter-active { transition: none; }
}
</style>
