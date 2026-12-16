<template>
  <div class="detail" data-motion="manual">
    <nav class="detail__crumbs" aria-label="Fil d'Ariane">
      <router-link :to="{ name: 'PageVehicules', query: retourCatalogue }">← Retour à la flotte</router-link>
    </nav>

    <!-- Chargement -->
    <div v-if="chargement" class="detail__grid" aria-busy="true" aria-label="Chargement du véhicule">
      <div class="skeleton skeleton--media"></div>
      <div class="skeleton-stack"><span class="skeleton" style="width: 40%"></span><span class="skeleton skeleton--title"></span><span class="skeleton"></span><span class="skeleton" style="width: 70%"></span></div>
    </div>

    <!-- Erreur / introuvable -->
    <div v-else-if="erreur" class="state" role="alert">
      <p class="state__title">{{ introuvable ? "Ce véhicule n'existe pas ou n'est plus proposé." : "Impossible d'afficher ce véhicule." }}</p>
      <p>{{ introuvable ? "Il a peut-être été retiré de la flotte. Découvrez nos autres voitures." : erreur }}</p>
      <div class="state__actions">
        <button v-if="!introuvable" type="button" class="btn btn-primary" @click="charger">Réessayer</button>
        <router-link :to="{ name: 'PageVehicules' }" class="btn btn-ghost">Voir la flotte</router-link>
      </div>
    </div>

    <template v-else-if="v">
      <div class="detail__grid">
        <!-- Galerie -->
        <div class="gallery">
          <div class="gallery__main">
            <img :src="photoActive?.url" :alt="photoActive?.alt || v.nom" fetchpriority="high" />
            <span class="gallery__badge" :class="{ 'is-off': !v.disponible }"><i aria-hidden="true"></i>{{ v.disponible ? "Disponible" : v.statut.libelle }}</span>
          </div>
          <div v-if="v.photos.length > 1" class="gallery__thumbs" role="list">
            <button v-for="(photo, i) in v.photos" :key="photo.url" type="button" role="listitem" class="gallery__thumb" :class="{ 'is-active': i === photoIndex }" :aria-label="`Photo ${i + 1}`" :aria-pressed="i === photoIndex" @click="photoIndex = i">
              <img :src="photo.url" alt="" loading="lazy" />
            </button>
          </div>
        </div>

        <!-- Résumé + réservation -->
        <div class="summary">
          <p class="eyebrow">{{ v.categorie?.nom }} · {{ v.annee }}</p>
          <h1 class="summary__title">{{ v.nom }}</h1>
          <p v-if="v.nb_avis" class="summary__rating">★ {{ v.note_moyenne }} <span>· {{ v.nb_avis }} avis vérifié{{ v.nb_avis > 1 ? "s" : "" }}</span></p>
          <p class="summary__price"><strong>{{ montant(v.prix_jour) }}</strong> {{ symbole() }} <span>/ jour</span></p>
          <p v-if="v.chauffeur_disponible" class="summary__driver">Avec chauffeur : + {{ formatPrix(v.prix_chauffeur_jour) }} / jour</p>

          <!-- Vérificateur de disponibilité -->
          <form class="booking" @submit.prevent="verifier">
            <p class="booking__title">Vos dates</p>
            <div class="booking__fields">
              <label class="field"><span>Départ</span><input v-model="dates.debutDate" type="date" :min="aujourdhui" required @change="corrigerRetour" /></label>
              <label class="field"><span>Heure</span><input v-model="dates.debutHeure" type="time" step="1800" required /></label>
              <label class="field"><span>Retour</span><input v-model="dates.finDate" type="date" :min="dates.debutDate || aujourdhui" required /></label>
              <label class="field"><span>Heure</span><input v-model="dates.finHeure" type="time" step="1800" required /></label>
            </div>
            <button type="submit" class="btn btn-ghost booking__check" :disabled="verification === 'encours'">
              {{ verification === "encours" ? "Vérification…" : "Vérifier la disponibilité" }}
            </button>
            <p v-if="dispo" class="booking__result" :class="dispo.disponible ? 'is-ok' : 'is-ko'" role="status">
              <span aria-hidden="true">{{ dispo.disponible ? "✓" : "✕" }}</span>{{ dispo.message }}
              <template v-if="dispo.disponible"> {{ nbJours }} jour{{ nbJours > 1 ? "s" : "" }} · environ {{ formatPrix(nbJours * v.prix_jour) }} hors options.</template>
            </p>
            <p v-else-if="erreurDates" class="booking__result is-ko" role="alert"><span aria-hidden="true">✕</span>{{ erreurDates }}</p>

            <div class="booking__actions">
              <button type="button" class="btn btn-primary" :disabled="!v.disponible" @click="aller('Reservation')">Réserver <span class="btn-arrow" aria-hidden="true">→</span></button>
              <button type="button" class="btn btn-ghost" :disabled="!v.disponible" @click="aller('Louer')">Louer aujourd'hui</button>
            </div>
            <p class="booking__hint">Réserver : une date future, la voiture vous est garantie. Louer : départ aujourd'hui, dans l'heure.</p>
          </form>
        </div>
      </div>

      <!-- Caractéristiques -->
      <section class="block" aria-labelledby="specs-title">
        <h2 id="specs-title" class="block__title">Caractéristiques</h2>
        <p v-if="v.description" class="block__lead">{{ v.description }}</p>
        <dl class="specs">
          <div><dt>Énergie</dt><dd>{{ libelle(v.carburant) }}</dd></div>
          <div><dt>Boîte</dt><dd>{{ libelle(v.transmission) }}</dd></div>
          <div><dt>Places</dt><dd>{{ v.places }}</dd></div>
          <div><dt>Portes</dt><dd>{{ v.portes }}</dd></div>
          <div v-if="v.coffre_litres"><dt>Coffre</dt><dd>{{ v.coffre_litres }} L</dd></div>
          <div v-if="v.puissance_ch"><dt>Puissance</dt><dd>{{ v.puissance_ch }} ch</dd></div>
          <div v-if="v.autonomie_km"><dt>Autonomie</dt><dd>{{ v.autonomie_km }} km</dd></div>
          <div v-else-if="v.consommation"><dt>Consommation</dt><dd>{{ v.consommation }}</dd></div>
          <div v-if="v.couleur"><dt>Couleur</dt><dd>{{ v.couleur }}</dd></div>
        </dl>
        <ul v-if="v.equipements.length" class="tags" aria-label="Équipements">
          <li v-for="e in v.equipements" :key="e.slug">{{ e.nom }}</li>
        </ul>
      </section>

      <!-- Conditions -->
      <section class="block block--split" aria-labelledby="conditions-title">
        <div>
          <h2 id="conditions-title" class="block__title">Conditions de location</h2>
          <ul class="conditions">
            <li><strong>Âge minimum</strong><span>{{ v.age_minimum }} ans</span></li>
            <li><strong>Permis</strong><span>depuis au moins {{ v.permis_annees_min }} an{{ v.permis_annees_min > 1 ? "s" : "" }}</span></li>
            <li><strong>Caution</strong><span>{{ formatPrix(v.caution) }}, restituée au retour</span></li>
            <li><strong>Kilométrage</strong><span>{{ v.km_inclus_jour ? `${v.km_inclus_jour} km inclus par jour` : "illimité" }}</span></li>
            <li v-if="config"><strong>Annulation</strong><span>gratuite jusqu'à {{ config.annulation_gratuite_heures }} h avant le départ</span></li>
          </ul>
        </div>
        <div v-if="v.agence" class="agency">
          <p class="eyebrow">Prise en charge</p>
          <p class="agency__name">{{ v.agence.nom }}</p>
          <p>{{ v.agence.adresse }}, {{ v.agence.commune }}</p>
          <p>{{ v.agence.ouverte_24h ? "Ouvert 24 h/24, 7 j/7" : `Aujourd'hui : ${horaireDuJour}` }}</p>
          <p v-if="v.agence.livraison_possible" class="agency__extra">Livraison à votre adresse possible</p>
          <div class="agency__links">
            <a v-if="v.agence.telephone" :href="`tel:${v.agence.telephone.replace(/\s/g, '')}`">Appeler</a>
            <a v-if="v.agence.whatsapp" :href="`https://wa.me/${v.agence.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener">WhatsApp</a>
            <a v-if="v.agence.latitude" :href="`https://www.google.com/maps/search/?api=1&query=${v.agence.latitude},${v.agence.longitude}`" target="_blank" rel="noopener">Itinéraire</a>
          </div>
        </div>
      </section>

      <!-- Avis -->
      <section v-if="v.avis.length" class="block" aria-labelledby="avis-title">
        <h2 id="avis-title" class="block__title">Ce qu'en disent nos clients</h2>
        <ul class="reviews">
          <li v-for="a in v.avis" :key="a.id" class="review">
            <p class="review__stars" :aria-label="`${a.note} sur 5`">{{ "★".repeat(a.note) }}<span>{{ "★".repeat(5 - a.note) }}</span></p>
            <p v-if="a.commentaire">« {{ a.commentaire }} »</p>
            <p class="review__author">{{ a.auteur }} · {{ new Date(a.date).toLocaleDateString("fr-FR", { month: "long", year: "numeric" }) }}</p>
            <p v-if="a.reponse_agence" class="review__reply">Réponse de Locavia : {{ a.reponse_agence }}</p>
          </li>
        </ul>
      </section>

      <!-- Similaires -->
      <section v-if="similaires.length" class="block" aria-labelledby="similaires-title">
        <h2 id="similaires-title" class="block__title">Vous aimerez aussi</h2>
        <div class="similar">
          <VehicleCard v-for="s in similaires" :key="s.id" :vehicule="s" compact @reserve="(x) => allerVers('Reservation', x)" @rent="(x) => allerVers('Louer', x)" />
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import VehicleCard from "../components/VehicleCard.vue";
import { catalogue, referentiel } from "../api/catalogue";
import { formatPrix, libelle, montant, symbole } from "../utils/format";

const route = useRoute();
const router = useRouter();

const v = ref(null);
const similaires = ref([]);
const config = ref(null);
const chargement = ref(true);
const erreur = ref("");
const introuvable = ref(false);
const photoIndex = ref(0);
const photoActive = computed(() => v.value?.photos?.[photoIndex.value] || (v.value ? { url: v.value.photo, alt: v.value.nom } : null));

const aujourdhui = (() => {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 10);
})();

// Le catalogue transmet ses dates dans l'URL (?debut=…&fin=…) : on les reprend.
const dates = reactive({ debutDate: "", debutHeure: "10:00", finDate: "", finHeure: "10:00" });
const dispo = ref(null);
const verification = ref("");
const erreurDates = ref("");

const retourCatalogue = computed(() => {
  const { debut, fin, agence } = route.query;
  return Object.fromEntries(Object.entries({ debut, fin, agence }).filter(([, x]) => x));
});

const nbJours = computed(() => {
  if (!dates.debutDate || !dates.finDate) return 0;
  const ms = new Date(`${dates.finDate}T${dates.finHeure}`) - new Date(`${dates.debutDate}T${dates.debutHeure}`);
  return Math.max(1, Math.ceil(ms / 86400000 - 1 / 24)); // 1 h de tolérance au retour
});

const JOURS = ["dimanche", "lundi", "mardi", "mercredi", "jeudi", "vendredi", "samedi"];
const horaireDuJour = computed(() => {
  const h = v.value?.agence?.horaires?.[JOURS[new Date().getDay()]];
  return h ? h.replace("-", " – ") : "fermé";
});

function lireDates() {
  const [dd, dh] = String(route.query.debut || "").split("T");
  const [fd, fh] = String(route.query.fin || "").split("T");
  Object.assign(dates, { debutDate: dd || "", debutHeure: dh?.slice(0, 5) || "10:00", finDate: fd || "", finHeure: fh?.slice(0, 5) || "10:00" });
}

function corrigerRetour() {
  dispo.value = null;
  if (dates.debutDate && (!dates.finDate || dates.finDate <= dates.debutDate)) {
    const d = new Date(`${dates.debutDate}T12:00`);
    d.setDate(d.getDate() + 1);
    dates.finDate = d.toISOString().slice(0, 10);
  }
}

async function charger() {
  chargement.value = true;
  erreur.value = "";
  introuvable.value = false;
  try {
    const reponse = await catalogue.fiche(route.params.id);
    v.value = reponse.data;
    similaires.value = reponse.similaires || [];
    photoIndex.value = 0;
    document.title = `${v.value.nom} — Locavia`;
    if (dates.debutDate && dates.finDate) verifier();
  } catch (e) {
    erreur.value = e.message;
    introuvable.value = e.statut === 404;
  } finally {
    chargement.value = false;
  }
}

async function verifier() {
  if (!v.value || !dates.debutDate || !dates.finDate) return;
  verification.value = "encours";
  erreurDates.value = "";
  dispo.value = null;
  try {
    dispo.value = await catalogue.disponibilite(v.value.slug, {
      debut: `${dates.debutDate}T${dates.debutHeure}`,
      fin: `${dates.finDate}T${dates.finHeure}`,
    });
  } catch (e) {
    erreurDates.value = e.champs?.debut?.[0] || e.champs?.fin?.[0] || e.message;
  } finally {
    verification.value = "";
  }
}

function requeteTunnel(vehicule) {
  const q = { ...retourCatalogue.value };
  if (dates.debutDate && dates.finDate) {
    q.debut = `${dates.debutDate}T${dates.debutHeure}`;
    q.fin = `${dates.finDate}T${dates.finHeure}`;
  }
  if (!q.agence && vehicule.agence?.id) q.agence = vehicule.agence.id;
  return q;
}

function aller(nom) {
  router.push({ name: nom, params: { id: v.value.slug }, query: requeteTunnel(v.value) });
}

function allerVers(nom, vehicule) {
  router.push({ name: nom, params: { id: vehicule.slug }, query: requeteTunnel(vehicule) });
}

referentiel.config().then((c) => { config.value = c; }).catch(() => {});

watch(() => route.params.id, (id) => {
  if (!id || route.name !== "DetailVehicule") return;
  lireDates();
  charger();
}, { immediate: true });
</script>

<style scoped>
.detail { width: min(100% - 2 * var(--gutter, 1.25rem), 80rem); margin: 0 auto; padding: 1.5rem 0 5rem; }
.detail__crumbs a { display: inline-flex; min-height: 44px; align-items: center; font-size: 0.9rem; font-weight: 700; color: var(--muted); }
.detail__crumbs a:hover { color: var(--text); }

.detail__grid { display: grid; gap: 2rem; margin-top: 0.5rem; }
@media (min-width: 1024px) { .detail__grid { grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); align-items: start; } }

/* Galerie */
.gallery__main { position: relative; overflow: hidden; aspect-ratio: 4 / 3; border-radius: 28px; background: var(--surface); }
.gallery__main img { width: 100%; height: 100%; object-fit: cover; }
.gallery__badge { position: absolute; top: 16px; left: 16px; display: inline-flex; align-items: center; gap: 0.45rem; border-radius: 999px; padding: 0.45rem 0.85rem; background: var(--glass); color: var(--text); font-size: 0.78rem; font-weight: 700; -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); }
.gallery__badge i { width: 7px; height: 7px; border-radius: 50%; background: var(--accent); box-shadow: 0 0 10px var(--accent); }
.gallery__badge.is-off i { background: var(--muted); box-shadow: none; }
.gallery__thumbs { display: flex; gap: 0.6rem; margin-top: 0.8rem; overflow-x: auto; }
.gallery__thumb { flex: 0 0 5.5rem; overflow: hidden; aspect-ratio: 4 / 3; border: 2px solid transparent; border-radius: 12px; opacity: 0.6; transition: opacity 200ms ease, border-color 200ms ease; }
.gallery__thumb img { width: 100%; height: 100%; object-fit: cover; }
.gallery__thumb.is-active, .gallery__thumb:hover { opacity: 1; border-color: var(--accent); }

/* Résumé */
.summary__title { margin-top: 0.8rem; font-family: var(--font-display); font-size: clamp(2.4rem, 5vw, 4.2rem); font-weight: 800; line-height: 0.95; letter-spacing: -0.045em; }
.summary__rating { margin-top: 0.8rem; font-weight: 800; color: var(--accent-text); }
.summary__rating span { font-weight: 600; color: var(--muted); }
.summary__price { margin-top: 1.2rem; font-size: 1rem; font-weight: 700; color: var(--muted); }
.summary__price strong { font-family: var(--font-display); font-size: 2.4rem; letter-spacing: -0.04em; color: var(--accent-text); }
.summary__driver { margin-top: 0.3rem; font-size: 0.88rem; color: var(--muted); }

.booking { display: grid; gap: 1rem; margin-top: 1.6rem; border: 1px solid var(--line); border-radius: 24px; padding: 1.3rem; background: var(--surface); }
.booking__title { font-weight: 800; }
.booking__fields { display: grid; grid-template-columns: 1.4fr 1fr; gap: 0.7rem; }
.booking__check { min-height: 46px; }
.booking__result { display: flex; gap: 0.6rem; border-radius: 14px; padding: 0.8rem 1rem; font-size: 0.9rem; line-height: 1.5; }
.booking__result span { font-weight: 900; }
.booking__result.is-ok { background: color-mix(in oklch, var(--accent) 16%, transparent); }
.booking__result.is-ko { background: color-mix(in oklch, var(--text) 8%, transparent); }
.booking__actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; }
.booking__actions .btn:disabled { cursor: not-allowed; opacity: 0.45; }
.booking__hint { font-size: 0.8rem; line-height: 1.5; color: var(--muted); }

.field { display: grid; gap: 0.35rem; min-width: 0; }
.field > span { font-size: 0.66rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.field input { min-height: 46px; width: 100%; border: 1px solid var(--line); border-radius: 12px; padding: 0 0.8rem; background: var(--field-bg); color: var(--text); font: inherit; }
.field input:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; background: var(--field-bg-focus); }

/* Blocs */
.block { margin-top: 4.5rem; }
.block__title { font-family: var(--font-display); font-size: clamp(1.7rem, 3.5vw, 2.6rem); font-weight: 700; letter-spacing: -0.04em; }
.block__lead { max-width: 44rem; margin-top: 1rem; line-height: 1.75; color: var(--muted); }
.block--split { display: grid; gap: 2rem; }
@media (min-width: 900px) { .block--split { grid-template-columns: 1.3fr 1fr; align-items: start; } }

.specs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1px; margin-top: 1.8rem; overflow: hidden; border: 1px solid var(--line); border-radius: 20px; background: var(--line); }
@media (min-width: 768px) { .specs { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
.specs div { padding: 1.1rem 1.2rem; background: var(--bg); }
.specs dt { font-size: 0.66rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.specs dd { margin-top: 0.35rem; font-size: 1.05rem; font-weight: 700; }

.tags { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 1.4rem; }
.tags li { border: 1px solid var(--line); border-radius: 999px; padding: 0.4rem 0.9rem; font-size: 0.85rem; font-weight: 600; }

.conditions { display: grid; margin-top: 1.4rem; }
.conditions li { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem 1.5rem; border-bottom: 1px solid var(--line); padding: 1rem 0; }
.conditions span { color: var(--muted); }

.agency { display: grid; gap: 0.4rem; border: 1px solid var(--line); border-radius: 24px; padding: 1.5rem; background: var(--surface); color: var(--muted); }
.agency__name { font-family: var(--font-display); font-size: 1.4rem; font-weight: 700; color: var(--text); }
.agency__extra { color: var(--accent-text); font-weight: 700; }
.agency__links { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.8rem; }
.agency__links a { display: inline-flex; min-height: 44px; align-items: center; border: 1px solid var(--line-strong); border-radius: 999px; padding: 0 1rem; font-size: 0.85rem; font-weight: 700; color: var(--text); }
.agency__links a:hover { border-color: var(--accent); }

.reviews { display: grid; gap: 1rem; margin-top: 1.6rem; }
@media (min-width: 768px) { .reviews { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.review { display: grid; gap: 0.7rem; border: 1px solid var(--line); border-radius: 20px; padding: 1.4rem; line-height: 1.65; }
.review__stars { color: var(--accent-text); letter-spacing: 0.1em; }
.review__stars span { color: var(--line-strong); }
.review__author { font-size: 0.85rem; font-weight: 700; color: var(--muted); }
.review__reply { border-left: 2px solid var(--accent); padding-left: 0.8rem; font-size: 0.88rem; color: var(--muted); }

.similar { display: grid; gap: 1.4rem; margin-top: 1.6rem; }
@media (min-width: 640px) { .similar { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1100px) { .similar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }

/* États */
.state { display: grid; justify-items: center; gap: 0.8rem; margin-top: 2rem; border: 1px dashed var(--line-strong); border-radius: 24px; padding: 4rem 1.5rem; text-align: center; color: var(--muted); }
.state__title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 700; color: var(--text); }
.state__actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.7rem; margin-top: 0.6rem; }

.skeleton { display: block; height: 1rem; border-radius: 8px; background: linear-gradient(100deg, var(--surface) 30%, var(--line) 50%, var(--surface) 70%) 0 0 / 300% 100%; animation: skeleton 1.4s ease-in-out infinite; }
.skeleton--media { height: auto; aspect-ratio: 4 / 3; border-radius: 28px; }
.skeleton--title { height: 3.5rem; }
.skeleton-stack { display: grid; gap: 1rem; align-content: start; }
@keyframes skeleton { to { background-position: -150% 0; } }
@media (prefers-reduced-motion: reduce) { .skeleton { animation: none; } .gallery__thumb { transition: none; } }
</style>
