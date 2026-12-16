<template>
  <div ref="root" class="home" data-motion="manual">
    <!-- SCÈNE 1 — Hero : voiture de luxe en fond, titre révélé par lignes, recherche -->
    <section ref="hero" class="hero" @pointermove="onHeroPointer">
      <div ref="heroMedia" class="hero__media" aria-hidden="true">
        <img ref="heroPhoto" class="hero__image" :src="heroImage.src" :srcset="heroImage.srcset" sizes="100vw" alt="" fetchpriority="high" decoding="async" />
      </div>
      <div class="hero__scrim" aria-hidden="true"></div>
      <div ref="glow" class="hero__glow" aria-hidden="true"></div>

      <div ref="heroContent" class="hero__content">
        <p class="eyebrow hero__fade">Location de voitures · Abidjan</p>
        <h1 class="hero__title" data-split-now>La route<br />vous va <em class="font-serif-accent">si bien.</em></h1>
        <p class="hero__lead hero__fade">Des véhicules contrôlés, des prix clairs et le plaisir de partir sans détour.</p>
      </div>

      <form class="hero__search hero__fade" novalidate @submit.prevent="onSearch">
        <label>
          <span>Prise en charge</span>
          <select v-model="filters.agence">
            <option value="">Toutes nos agences</option>
            <option v-for="agence in agences" :key="agence.id" :value="agence.id">{{ agence.nom }}</option>
          </select>
        </label>
        <label>
          <span>Départ</span>
          <input v-model="filters.debut" type="date" :min="minimumDate" />
        </label>
        <label>
          <span>Retour</span>
          <input v-model="filters.fin" type="date" :min="filters.debut || minimumDate" />
        </label>
        <label>
          <span>Catégorie</span>
          <select v-model="filters.categorie">
            <option value="">Toutes</option>
            <option v-for="categorie in categories" :key="categorie.slug" :value="categorie.slug">{{ categorie.nom }}</option>
          </select>
        </label>
        <button type="submit" class="btn btn-primary hero__submit">Voir les voitures <span class="btn-arrow" aria-hidden="true">→</span></button>
        <p v-if="searchError" class="hero__error" role="alert">{{ searchError }}</p>
      </form>

      <div class="hero__scroll hero__fade" aria-hidden="true"><span>Défiler</span><i></i></div>
    </section>

    <!-- SCÈNE 2 — Manifeste : les mots s'allument au scroll -->
    <section class="manifesto">
      <p class="eyebrow" data-reveal>(01) Notre idée</p>
      <p class="manifesto__text" data-words>
        Une bonne location, c'est celle qu'on oublie. Il ne reste que la route, la musique, et l'envie d'aller un peu plus loin.
      </p>
      <ul class="manifesto__benefits">
        <li v-for="benefit in benefits" :key="benefit.title" data-reveal>
          <strong>{{ benefit.title }}</strong>
          <span>{{ benefit.text }}</span>
        </li>
      </ul>
    </section>

    <div class="marquee" aria-hidden="true">
      <div ref="marquee" class="marquee__inner">
        <span v-for="n in 2" :key="n" class="marquee__group">
          <span v-for="word in marqueeWords" :key="word">{{ word }} <i>✦</i></span>
        </span>
      </div>
    </div>

    <!-- SCÈNE 3 — La flotte : défilement horizontal épinglé -->
    <section ref="fleet" class="fleet" aria-labelledby="fleet-title">
      <div class="fleet__head">
        <p class="eyebrow">(02) La flotte</p>
        <h2 id="fleet-title" data-split>Toute une flotte,<br /><em class="font-serif-accent">prête à partir.</em></h2>
      </div>
      <div ref="fleetTrack" class="fleet__track">
        <!-- 6 emplacements fixes : les animations sont mesurées avant l'arrivée des données -->
        <component :is="vehicule ? 'router-link' : 'div'" v-for="(vehicule, index) in fleetSlots" :key="index" :to="vehicule ? { name: 'DetailVehicule', params: { id: vehicule.slug } } : undefined" class="fleet-card" :class="{ 'is-loading': !vehicule }" :data-cursor="vehicule ? 'Voir' : null" :aria-busy="!vehicule">
          <div class="fleet-card__media"><img v-if="vehicule" :src="vehicule.photo" :alt="vehicule.nom" loading="lazy" class="fleet-card__img" /><span v-else class="fleet-card__img fleet-card__skeleton"></span></div>
          <div class="fleet-card__info">
            <span class="fleet-card__index">{{ String(index + 1).padStart(2, "0") }}</span>
            <span v-if="vehicule" class="fleet-card__name"><strong>{{ vehicule.nom }}</strong><small>{{ vehicule.categorie?.nom }} · {{ libelle(vehicule.carburant) }} · {{ libelle(vehicule.transmission) }}</small></span>
            <span v-else class="fleet-card__name"><strong>Chargement…</strong><small>&nbsp;</small></span>
            <span v-if="vehicule" class="fleet-card__price">{{ montant(vehicule.prix_jour) }} <small>{{ symbole() }} / jour</small></span>
          </div>
        </component>
        <router-link to="/vehicules" class="fleet-card fleet-card--more" data-cursor="Tout voir">
          <span>Voir {{ totalVehicules ? `les ${totalVehicules}` : "tous les" }}<br />véhicules</span>
          <span class="fleet-card__arrow" aria-hidden="true">→</span>
        </router-link>
      </div>
      <div class="fleet__progress" aria-hidden="true"><span ref="fleetBar"></span></div>
    </section>

    <!-- SCÈNE 4 — Comment ça marche : cartes qui s'empilent -->
    <section class="process" aria-labelledby="process-title">
      <div class="process__head">
        <p class="eyebrow">(03) Comment ça marche</p>
        <h2 id="process-title" data-split>Trois étapes,<br /><em class="font-serif-accent">zéro détour.</em></h2>
      </div>
      <div class="process__stack">
        <article v-for="(step, index) in steps" :key="step.title" class="process-card" :style="{ '--i': index }">
          <div class="process-card__copy">
            <span class="process-card__num">{{ String(index + 1).padStart(2, "0") }}</span>
            <h3>{{ step.title }}</h3>
            <p>{{ step.text }}</p>
          </div>
          <div class="process-card__media"><img :src="step.image" alt="" loading="lazy" /></div>
        </article>
      </div>
    </section>

    <!-- SCÈNE 5 — Chiffres -->
    <section class="stats" aria-label="Locavia en chiffres">
      <div v-for="stat in stats" :key="stat.label" class="stat" data-reveal>
        <strong><span :data-count="stat.value" :data-suffix="stat.suffix">{{ stat.value }}{{ stat.suffix }}</span></strong>
        <span>{{ stat.label }}</span>
      </div>
    </section>

    <!-- SCÈNE 6 — Avis -->
    <section class="quotes" aria-labelledby="quotes-title">
      <p class="eyebrow">(04) Ils sont partis avec nous</p>
      <h2 id="quotes-title" class="sr-only">Avis clients</h2>
      <div class="quotes__grid">
        <figure v-for="temoignage in temoignages" :key="temoignage.nom" class="quote" data-reveal>
          <blockquote>« {{ temoignage.message }} »</blockquote>
          <figcaption>
            <img :src="temoignage.photo" :alt="temoignage.nom" loading="lazy" />
            <span><strong>{{ temoignage.nom }}</strong><small>{{ temoignage.trajet }}</small></span>
          </figcaption>
        </figure>
      </div>
    </section>

    <!-- SCÈNE 7 — CTA : un cercle ambre s'ouvre -->
    <section ref="cta" class="cta" aria-labelledby="cta-title">
      <div ref="ctaCircle" class="cta__circle">
        <p class="cta__eyebrow">Votre prochaine escapade commence ici</p>
        <h2 id="cta-title" ref="ctaTitle">Prêt à<br /><em class="font-serif-accent">partir ?</em></h2>
        <router-link to="/vehicules" class="cta__button" data-magnetic data-cursor="Go">Choisir<br />ma voiture</router-link>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { catalogue, referentiel } from "../api/catalogue";
import { libelle, montant, symbole, versApi } from "../utils/format";
import { ScrollTrigger, gsap, whenReady } from "../motion";

// ------------------------------------------------------------- Réglages
const SETTINGS = {
  heroMouseShift: 18, // déplacement max (px) de la photo qui suit la souris
  fleetScrub: 1,
  marqueeDuration: 28,
};

const router = useRouter();
// ------------------------------------------------------------- Données (API)
const FLEET_SIZE = 6;
const fleetVehicules = ref([]);
const totalVehicules = ref(0);
const categories = ref([]);
const agences = ref([]);
const fleetSlots = computed(() => (fleetVehicules.value.length
  ? fleetVehicules.value
  : Array.from({ length: FLEET_SIZE }, () => null)));

async function chargerDonnees() {
  // Chaque bloc est indépendant : si l'un échoue, le reste de la page fonctionne.
  const [flotte, filtres, listeAgences] = await Promise.allSettled([
    catalogue.lister({ par_page: FLEET_SIZE }),
    catalogue.filtres(),
    referentiel.agences(),
  ]);
  if (flotte.status === "fulfilled") {
    fleetVehicules.value = flotte.value.data;
    totalVehicules.value = flotte.value.meta.total;
    stats[0].value = flotte.value.meta.total;
  }
  if (filtres.status === "fulfilled") categories.value = filtres.value.categories.filter((c) => c.nb > 0);
  if (listeAgences.status === "fulfilled") agences.value = listeAgences.value;
  await nextTick();
  ScrollTrigger.refresh(); // les cartes réelles peuvent changer les dimensions mesurées
}

// Photo de fond du hero : berline de luxe de nuit (taille adaptée à l'écran)
const HERO_PHOTO = "https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&q=80";
const heroImage = {
  src: `${HERO_PHOTO}&w=1800`,
  srcset: [900, 1400, 1800, 2400].map((w) => `${HERO_PHOTO}&w=${w} ${w}w`).join(", "),
};

const benefits = [
  { title: "Assurance incluse", text: "Roulez l'esprit léger, dès le premier kilomètre." },
  { title: "Kilométrage illimité", text: "Pour les grands départs comme les allers-retours." },
  { title: "Assistance 24/7", text: "Une équipe joignable à toute heure, partout." },
];
const marqueeWords = ["Assurance incluse", "Kilométrage illimité", "Assistance 24/7", "Flotte contrôlée", "Prix clairs"];

const steps = [
  { title: "Choisissez", text: "Comparez la flotte, filtrez par type, places ou carburant, et trouvez la voiture qui vous ressemble.", image: "https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=80" },
  { title: "Personnalisez", text: "GPS, siège enfant, durée à la semaine ou au mois : le prix se met à jour sous vos yeux.", image: "https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1200&q=80" },
  { title: "Partez", text: "Récupérez les clés à l'agence, payez sur place, et profitez de la route.", image: "https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=1200&q=80" },
];

const stats = reactive([
  { value: 15, suffix: "", label: "véhicules dans la flotte" },
  { value: 5000, suffix: "+", label: "clients accompagnés" },
  { value: 24, suffix: "/7", label: "assistance routière" },
  { value: 98, suffix: "%", label: "de clients satisfaits" },
]);

const temoignages = [
  { nom: "Jean Dupont", trajet: "Abidjan → Yamoussoukro", message: "Voiture impeccable, prise en charge en dix minutes. Je n'ai pensé qu'à la route.", photo: "https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=160&q=80" },
  { nom: "Marie K.", trajet: "Week-end à Assinie", message: "Le prix affiché était le prix payé. Simple, clair, agréable.", photo: "https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=160&q=80" },
  { nom: "Ali B.", trajet: "Déplacement pro, 2 semaines", message: "Réservation rapide et une équipe vraiment joignable. Je recommande.", photo: "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=160&q=80" },
];

// ------------------------------------------------------------- Recherche
const filters = reactive({ agence: "", debut: "", fin: "", categorie: "" });
const searchError = ref("");
const minimumDate = computed(() => {
  const date = new Date();
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
  return date.toISOString().slice(0, 10);
});

watch(() => [filters.debut, filters.fin], () => { searchError.value = ""; });

function onSearch() {
  searchError.value = "";
  const { agence, debut, fin, categorie } = filters;
  if (Boolean(debut) !== Boolean(fin)) { searchError.value = "Indiquez les deux dates pour rechercher une période."; return; }
  if (debut && debut < minimumDate.value) { searchError.value = "La date de départ ne peut pas être passée."; return; }
  if (debut && fin <= debut) { searchError.value = "La date de retour doit être après la date de départ."; return; }
  const query = {};
  if (categorie) query.categorie = categorie;
  if (agence) query.agence = agence;
  if (debut) query.debut = versApi(debut);
  if (fin) query.fin = versApi(fin);
  router.push({ name: "PageVehicules", query });
}

// ------------------------------------------------------------- Animations
const root = ref(null);
const hero = ref(null);
const glow = ref(null);
const heroMedia = ref(null);
const heroPhoto = ref(null);
const heroContent = ref(null);
const marquee = ref(null);
const fleet = ref(null);
const fleetTrack = ref(null);
const fleetBar = ref(null);
const cta = ref(null);
const ctaCircle = ref(null);
const ctaTitle = ref(null);

let ctx;
let glowX;
let glowY;
let mediaX;
let mediaY;

function onHeroPointer(event) {
  if (!glowX || event.pointerType === "touch") return;
  const rect = hero.value.getBoundingClientRect();
  glowX(event.clientX - rect.left);
  glowY(event.clientY - rect.top);
  // la photo glisse légèrement à l'opposé de la souris : effet de profondeur
  mediaX(((event.clientX - rect.left) / rect.width - 0.5) * -SETTINGS.heroMouseShift);
  mediaY(((event.clientY - rect.top) / rect.height - 0.5) * -SETTINGS.heroMouseShift);
}

onMounted(() => {
  chargerDonnees();
  ctx = gsap.context(() => {
    const mm = gsap.matchMedia();
    mm.add({
      motion: "(prefers-reduced-motion: no-preference)",
      desktop: "(min-width: 900px)",
    }, (context) => {
      const { motion, desktop } = context.conditions;
      if (!motion) return;

      // Intro du hero, jouée quand le préloader (ou le rideau) se retire
      const fades = hero.value.querySelectorAll(".hero__fade");
      gsap.set(fades, { autoAlpha: 0, y: 30 });
      gsap.set(heroPhoto.value, { autoAlpha: 0, scale: 1.2 });
      whenReady().then(() => {
        gsap.timeline({ delay: 0.1 })
          .to(heroPhoto.value, { autoAlpha: 1, scale: 1.04, duration: 2.4, ease: "expo.out" }, 0)
          .to(fades, { autoAlpha: 1, y: 0, duration: 1.1, ease: "power3.out", stagger: 0.1 }, 0.35);
      });

      // Lumière qui suit la souris
      glowX = gsap.quickTo(glow.value, "x", { duration: 1.2, ease: "power3" });
      glowY = gsap.quickTo(glow.value, "y", { duration: 1.2, ease: "power3" });
      mediaX = gsap.quickTo(heroMedia.value, "x", { duration: 1.4, ease: "power3" });
      mediaY = gsap.quickTo(heroMedia.value, "y", { duration: 1.4, ease: "power3" });

      // Au scroll : la photo descend plus lentement (parallax) et zoome, le texte monte
      gsap.timeline({
        scrollTrigger: { trigger: hero.value, start: "top top", end: "bottom top", scrub: 1 },
      })
        .to(heroContent.value, { yPercent: -35, autoAlpha: 0.1, ease: "none" }, 0)
        .to(heroMedia.value, { yPercent: 22, scale: 1.12, ease: "none" }, 0);

      // Marquee infini, qui change de sens et accélère avec le scroll
      const loop = gsap.to(marquee.value, { xPercent: -50, duration: SETTINGS.marqueeDuration, ease: "none", repeat: -1 });
      ScrollTrigger.create({
        trigger: marquee.value,
        start: "top bottom",
        end: "bottom top",
        onUpdate(self) {
          const boost = Math.min(4, 1 + Math.abs(self.getVelocity()) / 600);
          gsap.to(loop, { timeScale: self.direction * boost, duration: 0.2, overwrite: true });
          gsap.to(loop, { timeScale: self.direction, duration: 1.2, delay: 0.2, ease: "power2.out" });
        },
      });

      // La flotte : défilement horizontal épinglé (desktop) avec parallax dans chaque image
      if (desktop) {
        fleet.value.classList.add("is-pinned"); // mise en page plein écran avant la mesure du pin
        const track = fleetTrack.value;
        const distance = () => track.scrollWidth - window.innerWidth + parseFloat(getComputedStyle(track).paddingLeft || 0);
        const horizontal = gsap.to(track, {
          x: () => -distance(),
          ease: "none",
          scrollTrigger: {
            trigger: fleet.value,
            start: "top top",
            end: () => `+=${distance()}`,
            pin: true,
            scrub: SETTINGS.fleetScrub,
            invalidateOnRefresh: true,
            onUpdate: (self) => { if (fleetBar.value) fleetBar.value.style.transform = `scaleX(${self.progress})`; },
          },
        });
        track.querySelectorAll(".fleet-card__img").forEach((img) => {
          gsap.fromTo(img, { xPercent: -9 }, {
            xPercent: 9,
            ease: "none",
            scrollTrigger: { trigger: img.closest(".fleet-card"), containerAnimation: horizontal, start: "left right", end: "right left", scrub: true },
          });
        });
        return () => fleet.value?.classList.remove("is-pinned");
      }
      return undefined;
    });

    // Cartes empilées : la carte du dessous recule quand la suivante arrive
    mm.add("(prefers-reduced-motion: no-preference)", () => {
      const cards = gsap.utils.toArray(".process-card", root.value);
      cards.forEach((card, index) => {
        const next = cards[index + 1];
        if (!next) return;
        gsap.to(card, {
          scale: 0.9,
          "--shade": 0.65,
          ease: "none",
          scrollTrigger: { trigger: next, start: "top bottom", end: "top 20%", scrub: true },
        });
      });

      // CTA : le cercle ambre s'ouvre jusqu'à remplir l'écran
      gsap.timeline({ scrollTrigger: { trigger: cta.value, start: "top 85%", end: "center center", scrub: 1 } })
        .fromTo(ctaCircle.value, { clipPath: "circle(9% at 50% 55%)" }, { clipPath: "circle(78% at 50% 50%)", ease: "none" }, 0)
        .from(ctaTitle.value, { scale: 0.6, yPercent: 30, ease: "none" }, 0);
    });
  }, root.value);
});

onBeforeUnmount(() => ctx?.revert());
</script>

<style scoped>
.home { color: var(--text); }
.home h2 { font-size: clamp(2.6rem, 6.5vw, 6.5rem); font-weight: 700; line-height: 0.95; letter-spacing: -0.045em; }
.home h2 em { color: var(--accent-text); }

/* ------------------------------------------------------------ Hero */
.hero {
  position: relative;
  display: grid;
  min-height: 100svh;
  grid-template-rows: 1fr auto;
  overflow: hidden;
  padding: 120px var(--gutter) 32px;
  isolation: isolate;
}

.hero__glow {
  position: absolute;
  top: 0;
  left: 0;
  z-index: -2;
  width: 900px;
  height: 900px;
  margin: -450px 0 0 -450px;
  border-radius: 50%;
  background: radial-gradient(circle, oklch(0.82 0.155 75 / 0.22), transparent 62%);
  transform: translate(65vw, 45vh);
  pointer-events: none;
}

.hero::after {
  content: "";
  position: absolute;
  inset: auto 0 0;
  z-index: -1;
  height: 40%;
  background: linear-gradient(to top, var(--bg), transparent);
  pointer-events: none;
}

/* Photo de fond : débordement de 4 % pour que le mouvement souris ne laisse pas de bord vide */
.hero__media { position: absolute; inset: -4%; z-index: -3; will-change: transform; }
.hero__image { width: 100%; height: 100%; object-fit: cover; object-position: 68% 55%; }

/* Voile qui garde le texte lisible : couleur du fond à gauche, photo libre à droite */
.hero__scrim {
  position: absolute;
  inset: 0;
  z-index: -2;
  background:
    linear-gradient(to bottom, var(--hero-scrim-mid) 0%, transparent 24%),
    linear-gradient(90deg, var(--hero-scrim-strong) 0%, var(--hero-scrim-mid) 42%, transparent 78%),
    linear-gradient(to top, var(--bg) 0%, transparent 38%);
  pointer-events: none;
}

.hero__content { position: relative; z-index: 2; align-self: center; pointer-events: none; }
.hero__content > * { pointer-events: auto; }

.hero__title {
  margin-top: 1.2rem;
  font-size: clamp(3.3rem, 10.5vw, 11rem);
  font-weight: 800;
  line-height: 0.9;
  letter-spacing: -0.055em;
}

.hero__title em { color: var(--accent-text); font-size: 1.04em; }
.hero__lead { max-width: 30rem; margin-top: 1.5rem; font-size: clamp(1rem, 1.3vw, 1.15rem); line-height: 1.6; color: var(--muted); }

.hero__search {
  position: relative;
  z-index: 2;
  display: grid;
  gap: 1px;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 24px;
  background: var(--line);
  -webkit-backdrop-filter: blur(18px);
  backdrop-filter: blur(18px);
}

.hero__search label {
  display: grid;
  gap: 0.35rem;
  padding: 0.9rem 1.2rem;
  background: var(--field-bg);
  transition: background 300ms ease;
}

.hero__search label:focus-within { background: var(--field-bg-focus); }

.hero__search label > span {
  font-size: 0.66rem;
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--muted);
}

.hero__search :is(input, select) {
  width: 100%;
  min-height: 30px;
  border: 0;
  background: transparent;
  color: var(--text);
  font-size: 1rem;
  font-weight: 600;
  outline: none;
}

.hero__search input::placeholder { color: var(--muted); opacity: 0.8; }
.hero__search select option { background: var(--surface); }
.hero__submit { min-height: 64px; border-radius: 0; }

.hero__error {
  grid-column: 1 / -1;
  padding: 0.75rem 1.2rem;
  background: var(--field-bg-focus);
  color: var(--accent-text);
  font-size: 0.9rem;
  font-weight: 700;
}

.hero__scroll {
  display: none;
  position: absolute;
  right: var(--gutter);
  top: 50%;
  align-items: center;
  gap: 0.8rem;
  writing-mode: vertical-rl;
  font-size: 0.66rem;
  font-weight: 700;
  letter-spacing: 0.25em;
  text-transform: uppercase;
  color: var(--muted);
}

.hero__scroll i { position: relative; width: 1px; height: 64px; overflow: hidden; background: var(--line); }
.hero__scroll i::after { content: ""; position: absolute; inset: 0; background: var(--accent); animation: scroll-cue 1.8s var(--ease-in-out) infinite; }

@keyframes scroll-cue {
  0% { transform: translateY(-100%); }
  100% { transform: translateY(100%); }
}

/* Mobile : le texte prend toute la largeur, le voile descend du haut */
@media (max-width: 899px) {
  .hero__image { object-position: 62% 50%; }
  .hero__scrim {
    background: linear-gradient(to bottom, var(--hero-scrim-strong) 0%, var(--hero-scrim-mid) 50%, var(--bg) 100%);
  }
}

@media (min-width: 640px) {
  .hero__search { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .hero__submit { grid-column: 1 / -1; }
}

@media (min-width: 1100px) {
  .hero__search { grid-template-columns: 1.3fr 1fr 1fr 1fr auto; border-radius: 999px; }
  .hero__search label:first-child { padding-left: 1.8rem; }
  .hero__submit { grid-column: auto; min-height: 76px; padding: 0 2rem; }
  .hero__scroll { display: flex; }
}

/* ------------------------------------------------------------ Manifeste */
.manifesto { padding: clamp(96px, 14vw, 200px) var(--gutter) clamp(64px, 8vw, 120px); }

.manifesto__text {
  max-width: 22ch;
  margin-top: 2rem;
  font-family: var(--font-display);
  font-size: clamp(2rem, 5.2vw, 5.4rem);
  font-weight: 600;
  line-height: 1.04;
  letter-spacing: -0.035em;
}

.manifesto__benefits {
  display: grid;
  gap: 2rem;
  margin-top: clamp(56px, 7vw, 100px);
  border-top: 1px solid var(--line);
  padding-top: 2rem;
}

.manifesto__benefits li { display: grid; gap: 0.5rem; }
.manifesto__benefits strong { font-family: var(--font-display); font-size: 1.25rem; font-weight: 700; }
.manifesto__benefits span { max-width: 26ch; color: var(--muted); line-height: 1.6; }

@media (min-width: 768px) {
  .manifesto__benefits { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

/* ------------------------------------------------------------ Marquee */
.marquee {
  overflow: hidden;
  border-block: 1px solid var(--line);
  padding: 1.4rem 0;
  white-space: nowrap;
}

.marquee__inner { display: inline-flex; will-change: transform; }
.marquee__group { display: inline-flex; }

.marquee__group > span {
  display: inline-flex;
  align-items: center;
  gap: 2.5rem;
  padding-right: 2.5rem;
  font-family: var(--font-display);
  font-size: clamp(1.8rem, 4.5vw, 4rem);
  font-weight: 700;
  letter-spacing: -0.03em;
}

.marquee__group > span:nth-child(even) { font-family: var(--font-serif); font-style: italic; font-weight: 400; color: var(--muted); }
.marquee__group i { font-style: normal; font-size: 0.5em; color: var(--accent-text); }

/* ------------------------------------------------------------ Flotte */
.fleet { position: relative; padding: clamp(96px, 12vw, 160px) 0 0; }
.fleet__head { padding: 0 var(--gutter); }

.fleet__track {
  display: flex;
  gap: clamp(16px, 2vw, 28px);
  margin-top: clamp(40px, 5vw, 64px);
  overflow-x: auto;
  padding: 0 var(--gutter) 24px;
  scroll-snap-type: x mandatory;
  scroll-padding-inline: var(--gutter);
  scrollbar-width: none;
}

.fleet__track::-webkit-scrollbar { display: none; }

.fleet.is-pinned { display: flex; height: 100vh; flex-direction: column; justify-content: center; padding-top: 84px; }
.fleet.is-pinned .fleet__track { overflow: visible; margin-top: 3rem; padding-bottom: 0; }
.fleet.is-pinned .fleet__head h2 { font-size: clamp(2.4rem, 5vw, 5rem); }

.fleet-card {
  display: flex;
  flex: 0 0 min(82vw, 520px);
  flex-direction: column;
  gap: 1rem;
  scroll-snap-align: start;
  color: var(--text);
}

.fleet-card__media { overflow: hidden; aspect-ratio: 4 / 3; border-radius: 20px; background: var(--surface); }

.fleet-card__img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transform: scale(1.22);
  transition: filter 600ms ease;
  filter: saturate(0.85) brightness(0.92);
}

.fleet-card:hover .fleet-card__img, .fleet-card:focus-visible .fleet-card__img { filter: saturate(1.1) brightness(1); }

.fleet-card__info { display: grid; grid-template-columns: auto 1fr auto; align-items: start; gap: 1rem; }
.fleet-card__index { font-size: 0.75rem; font-weight: 700; color: var(--accent-text); padding-top: 0.35rem; }
.fleet-card__name strong { display: block; font-family: var(--font-display); font-size: 1.45rem; font-weight: 700; letter-spacing: -0.02em; }
.fleet-card__name small { color: var(--muted); font-size: 0.85rem; }
.fleet-card__price { font-family: var(--font-display); font-size: 1.45rem; font-weight: 700; text-align: right; }
.fleet-card__skeleton { display: block; width: 100%; height: 100%; background: linear-gradient(100deg, var(--surface) 30%, var(--surface-2, var(--line)) 50%, var(--surface) 70%) 0 0 / 300% 100%; animation: skeleton 1.4s ease-in-out infinite; }
.fleet-card.is-loading { pointer-events: none; }
@keyframes skeleton { to { background-position: -150% 0; } }
@media (prefers-reduced-motion: reduce) { .fleet-card__skeleton { animation: none; } }
.fleet-card__price small { display: block; font-family: var(--font-body); font-size: 0.75rem; font-weight: 600; color: var(--muted); }

.fleet-card--more {
  flex-basis: min(70vw, 380px);
  justify-content: space-between;
  aspect-ratio: 4 / 3;
  border: 1px solid var(--line-strong);
  border-radius: 20px;
  padding: 2rem;
  font-family: var(--font-display);
  font-size: clamp(1.8rem, 3vw, 2.6rem);
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.03em;
  transition: background 500ms var(--ease-out), color 500ms var(--ease-out);
}

.fleet-card--more:hover { background: var(--accent); color: var(--accent-ink); }
.fleet-card__arrow { align-self: flex-end; font-size: 3rem; transition: transform 500ms var(--ease-out); }
.fleet-card--more:hover .fleet-card__arrow { transform: translateX(10px) rotate(-45deg); }

.fleet__progress { display: none; height: 1px; margin: 2.5rem var(--gutter) 0; background: var(--line); }
.fleet__progress span { display: block; height: 100%; background: var(--accent); transform: scaleX(0); transform-origin: left; }
.fleet.is-pinned .fleet__progress { display: block; }

/* ------------------------------------------------------------ Process */
.process { padding: clamp(110px, 14vw, 200px) var(--gutter) 0; }
.process__stack { display: grid; gap: 24px; margin-top: clamp(48px, 6vw, 80px); }

.process-card {
  --shade: 0;
  position: sticky;
  top: calc(100px + var(--i) * 28px);
  display: grid;
  overflow: hidden;
  min-height: min(72vh, 620px);
  border: 1px solid var(--line);
  border-radius: 28px;
  background: var(--surface);
  transform-origin: 50% 0;
}

.process-card::after {
  content: "";
  position: absolute;
  inset: 0;
  background: var(--bg);
  opacity: var(--shade);
  pointer-events: none;
}

.process-card__copy { display: flex; flex-direction: column; justify-content: space-between; gap: 2rem; padding: clamp(28px, 4vw, 56px); }
.process-card__num { font-family: var(--font-display); font-size: clamp(4rem, 10vw, 9rem); font-weight: 800; line-height: 0.8; letter-spacing: -0.06em; color: var(--accent-text); }
.process-card h3 { font-family: var(--font-display); font-size: clamp(2rem, 4vw, 3.6rem); font-weight: 700; letter-spacing: -0.04em; }
.process-card p { max-width: 34ch; margin-top: 0.8rem; color: var(--muted); font-size: 1.05rem; line-height: 1.65; }
.process-card__media { min-height: 240px; }
.process-card__media img { width: 100%; height: 100%; object-fit: cover; }

@media (min-width: 900px) {
  .process-card { grid-template-columns: 1fr 1.1fr; }
}

/* ------------------------------------------------------------ Chiffres */
.stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1px;
  margin: clamp(110px, 14vw, 200px) var(--gutter) 0;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 28px;
  background: var(--line);
}

.stat { display: grid; gap: 0.6rem; padding: clamp(24px, 4vw, 48px); background: var(--bg); }
.stat strong { font-family: var(--font-display); font-size: clamp(2.2rem, 4.4vw, 4.4rem); white-space: nowrap; font-weight: 700; line-height: 1; letter-spacing: -0.05em; }
.stat > span { color: var(--muted); font-size: 0.92rem; }

@media (min-width: 900px) {
  .stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

/* ------------------------------------------------------------ Avis */
.quotes { padding: clamp(110px, 14vw, 200px) var(--gutter) 0; }
.quotes__grid { display: grid; gap: clamp(32px, 4vw, 56px); margin-top: 2.5rem; }
.quote { display: flex; flex-direction: column; justify-content: space-between; gap: 2rem; border-top: 1px solid var(--line); padding-top: 2rem; }
.quote blockquote { font-family: var(--font-serif); font-size: clamp(1.6rem, 2.6vw, 2.3rem); font-style: italic; line-height: 1.2; }
.quote figcaption { display: flex; align-items: center; gap: 0.9rem; }
.quote img { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; filter: grayscale(1); }
.quote strong { display: block; font-size: 0.95rem; }
.quote small { color: var(--muted); font-size: 0.82rem; }

@media (min-width: 900px) {
  .quotes__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

/* ------------------------------------------------------------ CTA */
.cta { padding: clamp(110px, 14vw, 200px) var(--gutter) 0; }

.cta__circle {
  display: flex;
  min-height: 100vh;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2.5rem;
  overflow: hidden;
  border-radius: 32px;
  background: var(--accent);
  color: var(--accent-ink);
  text-align: center;
  padding: 2rem;
}

.cta__eyebrow { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.22em; text-transform: uppercase; }
.cta__circle h2 { font-size: clamp(3.5rem, 13vw, 13rem); font-weight: 800; line-height: 0.85; }
.home .cta__circle h2 em { color: var(--accent-ink); }

.cta__button {
  display: grid;
  width: clamp(150px, 16vw, 210px);
  aspect-ratio: 1;
  place-items: center;
  border-radius: 50%;
  background: var(--accent-ink);
  color: var(--accent-text);
  font-weight: 800;
  line-height: 1.2;
  transition: background 400ms ease, color 400ms ease;
}

.cta__button:hover { background: var(--text); color: var(--accent-ink); }
</style>
