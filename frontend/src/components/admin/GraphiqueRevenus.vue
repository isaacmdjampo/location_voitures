<template>
  <figure class="graph">
    <div class="graph__zone" @pointermove="survol" @pointerleave="actif = null">
      <!-- Graduations (texte HTML : il ne se déforme pas avec le SVG étiré) -->
      <div class="graph__grille" aria-hidden="true">
        <span v-for="g in graduations" :key="g.valeur" class="graph__ligne" :style="{ bottom: `${g.pos}%` }">
          <span class="graph__val">{{ g.texte }}</span>
        </span>
      </div>

      <svg class="graph__svg" :class="{ 'is-pret': pret }" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient :id="idDegrade" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="var(--accent)" stop-opacity="0.32" />
            <stop offset="1" stop-color="var(--accent)" stop-opacity="0" />
          </linearGradient>
        </defs>
        <path :d="aire" :fill="`url(#${idDegrade})`" />
        <path :d="ligne" class="graph__trait" fill="none" vector-effect="non-scaling-stroke" />
      </svg>

      <!-- Réticule + point + infobulle -->
      <template v-if="actif !== null">
        <span class="graph__reticule" :style="{ left: `${x(actif)}%` }" aria-hidden="true"></span>
        <span class="graph__point" :style="{ left: `${x(actif)}%`, bottom: `${y(serie[actif].revenus)}%` }" aria-hidden="true"></span>
        <div class="graph__bulle" :class="{ 'is-gauche': actif > serie.length * 0.62 }" :style="{ left: `${x(actif)}%` }" aria-hidden="true">
          <strong>{{ dateLongueJour(serie[actif].date) }}</strong>
          <span>{{ formatPrix(serie[actif].revenus) }} encaissés</span>
          <span class="graph__bulle-sec">{{ serie[actif].reservations }} nouvelle{{ serie[actif].reservations > 1 ? "s" : "" }} réservation{{ serie[actif].reservations > 1 ? "s" : "" }}</span>
        </div>
      </template>
    </div>

    <div class="graph__axe" aria-hidden="true">
      <span v-for="i in reperes" :key="i" :style="{ left: `${x(i)}%` }">{{ jourCourt(serie[i].date) }}</span>
    </div>

    <!-- Lecture non visuelle : résumé + tableau complet -->
    <figcaption class="sr-only">
      Revenus nets encaissés par jour sur les {{ serie.length }} derniers jours : {{ formatPrix(total) }} au total,
      meilleur jour le {{ meilleur ? dateLongueJour(meilleur.date) : "" }} avec {{ meilleur ? formatPrix(meilleur.revenus) : "" }}.
    </figcaption>
    <table class="sr-only">
      <thead><tr><th scope="col">Jour</th><th scope="col">Revenus nets</th><th scope="col">Nouvelles réservations</th></tr></thead>
      <tbody>
        <tr v-for="p in serie" :key="p.date"><th scope="row">{{ dateLongueJour(p.date) }}</th><td>{{ formatPrix(p.revenus) }}</td><td>{{ p.reservations }}</td></tr>
      </tbody>
    </table>
  </figure>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { devise, formatPrix, TAUX_EUR } from "../../utils/format";

const props = defineProps({
  serie: { type: Array, required: true }, // [{ date: "2026-12-01", revenus, reservations }]
});

const idDegrade = `degrade-${Math.random().toString(36).slice(2, 8)}`;
const actif = ref(null);
const pret = ref(false);

const compact = new Intl.NumberFormat("fr-FR", { notation: "compact", maximumFractionDigits: 1 });

/** Plafond « rond » au-dessus du maximum, pour des graduations lisibles. */
const plafond = computed(() => {
  const max = Math.max(0, ...props.serie.map((p) => p.revenus));
  if (!max) return 100000;
  const pas = 10 ** Math.floor(Math.log10(max));
  return Math.ceil((max * 1.08) / pas) * pas;
});

const total = computed(() => props.serie.reduce((s, p) => s + p.revenus, 0));
const meilleur = computed(() => props.serie.reduce((m, p) => (!m || p.revenus > m.revenus ? p : m), null));

const x = (i) => (props.serie.length > 1 ? (i / (props.serie.length - 1)) * 100 : 50);
const y = (v) => (v / plafond.value) * 100;

const points = computed(() => props.serie.map((p, i) => [x(i), 100 - y(p.revenus)]));
const ligne = computed(() => points.value.map(([px, py], i) => `${i ? "L" : "M"}${px.toFixed(2)} ${py.toFixed(2)}`).join(" "));
const aire = computed(() => (points.value.length ? `${ligne.value} L100 100 L0 100 Z` : ""));

const graduations = computed(() => [0, 0.5, 1].map((f) => {
  const valeur = plafond.value * f;
  const affiche = devise.value === "EUR" ? valeur / TAUX_EUR : valeur;
  return { valeur, pos: f * 100, texte: f ? `${compact.format(affiche)} ${devise.value === "EUR" ? "€" : ""}`.trim() : "0" };
}));

// Une date sur 7 en repère, plus la dernière
const reperes = computed(() => {
  const n = props.serie.length;
  const r = [];
  for (let i = 0; i < n; i += 7) r.push(i);
  if (n && n - 1 - r[r.length - 1] >= 4) r.push(n - 1);
  return r;
});

const jourCourt = (d) => new Date(`${d}T12:00:00Z`).toLocaleDateString("fr-FR", { day: "numeric", month: "short", timeZone: "UTC" });
const dateLongueJour = (d) => new Date(`${d}T12:00:00Z`).toLocaleDateString("fr-FR", { weekday: "long", day: "numeric", month: "long", timeZone: "UTC" });

function survol(e) {
  if (!props.serie.length) return;
  const zone = e.currentTarget.getBoundingClientRect();
  const f = Math.min(1, Math.max(0, (e.clientX - zone.left) / zone.width));
  actif.value = Math.round(f * (props.serie.length - 1));
}

onMounted(() => requestAnimationFrame(() => (pret.value = true)));
</script>

<style scoped>
.graph { display: grid; gap: 0.6rem; margin: 0; }
.graph__zone { position: relative; height: clamp(190px, 26vw, 260px); margin-left: 3.2rem; touch-action: pan-y; cursor: crosshair; }
.graph__grille { position: absolute; inset: 0; pointer-events: none; }
.graph__ligne { position: absolute; right: 0; left: 0; height: 0; border-top: 1px dashed var(--line); }
.graph__ligne:first-child { border-top-style: solid; border-color: var(--line-strong); }
.graph__val { position: absolute; right: calc(100% + 0.6rem); transform: translateY(-50%); font-size: 0.72rem; color: var(--muted); white-space: nowrap; font-variant-numeric: tabular-nums; }

.graph__svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; clip-path: inset(0 100% 0 0); transition: clip-path 1400ms var(--ease-out); }
.graph__svg.is-pret { clip-path: inset(-4px -4px -4px -4px); }
.graph__trait { stroke: var(--accent); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }

.graph__reticule { position: absolute; top: 0; bottom: 0; width: 0; border-left: 1px solid var(--line-strong); pointer-events: none; }
.graph__point { position: absolute; width: 10px; height: 10px; border: 2px solid var(--surface); border-radius: 50%; background: var(--accent); transform: translate(-50%, 50%); pointer-events: none; }
.graph__bulle { position: absolute; top: 0; z-index: 2; display: grid; gap: 0.15rem; min-width: 190px; padding: 0.6rem 0.8rem; border: 1px solid var(--line-strong); border-radius: 12px; background: var(--surface-2); box-shadow: 0 14px 40px oklch(0 0 0 / 0.25); font-size: 0.82rem; transform: translateX(12px); pointer-events: none; }
.graph__bulle.is-gauche { transform: translateX(calc(-100% - 12px)); }
.graph__bulle strong { font-size: 0.78rem; color: var(--muted); }
.graph__bulle strong::first-letter { text-transform: uppercase; }
.graph__bulle span { font-variant-numeric: tabular-nums; }
.graph__bulle-sec { color: var(--muted); }

.graph__axe { position: relative; height: 1.2rem; margin-left: 3.2rem; }
.graph__axe span { position: absolute; transform: translateX(-50%); font-size: 0.72rem; color: var(--muted); white-space: nowrap; }
.graph__axe span:first-child { transform: none; }
.graph__axe span:last-child:not(:first-child) { transform: translateX(-100%); }

@media (prefers-reduced-motion: reduce) {
  .graph__svg { transition: none; clip-path: none; }
}
</style>
