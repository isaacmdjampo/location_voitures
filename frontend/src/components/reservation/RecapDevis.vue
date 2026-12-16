<template>
  <div class="recap" :class="{ 'is-loading': chargement }">
    <div class="recap__vehicule">
      <img v-if="vehicule?.photo" :src="vehicule.photo" :alt="vehicule.nom" width="120" height="80" loading="lazy" />
      <div>
        <p class="recap__kicker">{{ mode === "location" ? "Location immédiate" : "Réservation" }}</p>
        <p class="recap__nom">{{ vehicule?.nom }}</p>
        <p v-if="vehicule?.categorie" class="recap__cat">{{ vehicule.categorie.nom }}</p>
      </div>
    </div>

    <dl v-if="devis" class="recap__dates">
      <div><dt>Départ</dt><dd>{{ dateHeure(devis.debut) }}</dd></div>
      <div><dt>Retour</dt><dd>{{ dateHeure(devis.fin) }}</dd></div>
      <div><dt>Durée</dt><dd>{{ devis.nb_jours }} jour{{ devis.nb_jours > 1 ? "s" : "" }}</dd></div>
    </dl>

    <ul v-if="devis" class="recap__lignes">
      <li v-for="l in devis.lignes" :key="l.code" :class="{ 'is-remise': l.montant < 0 }">
        <span>{{ l.libelle }}</span>
        <span>{{ l.montant < 0 ? "−" : "" }}{{ formatPrix(Math.abs(l.montant)) }}</span>
      </li>
    </ul>
    <div v-else class="recap__vide">
      <span></span><span></span><span></span>
    </div>

    <button v-if="devis?.prochaine_remise && devis.prochaine_remise.jours_manquants <= 3" type="button" class="recap__nudge" @click="$emit('prolonger', devis.prochaine_remise.jours_manquants)">
      <strong>−{{ devis.prochaine_remise.pourcentage }} %</strong>
      en ajoutant {{ devis.prochaine_remise.jours_manquants }} jour{{ devis.prochaine_remise.jours_manquants > 1 ? "s" : "" }}
      <span aria-hidden="true">→</span>
    </button>

    <div class="recap__total" aria-live="polite">
      <span>Total</span>
      <strong>{{ formatPrix(totalAffiche) }}</strong>
    </div>
    <p v-if="devis?.economies" class="recap__economies">Vous économisez {{ formatPrix(devis.economies) }}</p>
    <p v-if="devise === 'EUR' && devis" class="recap__note">Montant indicatif en euros. Paiement en FCFA : {{ formatPrix(devis.total, "XOF") }}.</p>

    <ul v-if="devis" class="recap__infos">
      <li>Caution : {{ formatPrix(devis.caution) }}, bloquée puis restituée au retour</li>
      <li>{{ devis.km_inclus ? `${formatNombre(devis.km_inclus)} km inclus` : "Kilométrage illimité" }}</li>
      <li>Annulation gratuite jusqu'à {{ config?.annulation_gratuite_heures ?? 48 }} h avant le départ</li>
    </ul>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from "vue";
import { dateHeure, devise, formatNombre, formatPrix } from "../../utils/format";

const props = defineProps({
  vehicule: { type: Object, default: null },
  devis: { type: Object, default: null },
  chargement: { type: Boolean, default: false },
  mode: { type: String, default: "reservation" },
  config: { type: Object, default: null },
});
defineEmits(["prolonger"]);

// Le total « roule » vers sa nouvelle valeur (sauf si l'utilisateur préfère moins d'animations).
const totalAffiche = ref(props.devis?.total ?? 0);
let raf = 0;
const reduit = typeof matchMedia === "function" && matchMedia("(prefers-reduced-motion: reduce)").matches;

watch(() => props.devis?.total, (cible) => {
  if (cible == null) return;
  cancelAnimationFrame(raf);
  const depart = totalAffiche.value;
  if (reduit || !depart) { totalAffiche.value = cible; return; }
  const t0 = performance.now();
  const duree = 550;
  const pas = (t) => {
    const p = Math.min(1, (t - t0) / duree);
    const e = 1 - Math.pow(1 - p, 4); // power4.out
    totalAffiche.value = Math.round(depart + (cible - depart) * e);
    if (p < 1) raf = requestAnimationFrame(pas);
  };
  raf = requestAnimationFrame(pas);
}, { immediate: true });

onBeforeUnmount(() => cancelAnimationFrame(raf));
</script>

<style scoped>
.recap { display: grid; gap: 1.1rem; padding: 1.4rem; border: 1px solid var(--line); border-radius: 24px; background: var(--surface); }
.recap__vehicule { display: flex; align-items: center; gap: 1rem; }
.recap__vehicule img { width: 96px; height: 64px; flex: none; border-radius: 12px; object-fit: cover; background: var(--surface-2); }
.recap__kicker { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--accent-text); }
.recap__nom { font-family: var(--font-display); font-size: 1.25rem; font-weight: 700; line-height: 1.15; }
.recap__cat { font-size: 0.85rem; color: var(--muted); }

.recap__dates { display: grid; gap: 0.45rem; padding: 0.9rem 0; border-block: 1px solid var(--line); font-size: 0.9rem; }
.recap__dates div { display: flex; justify-content: space-between; gap: 1rem; }
.recap__dates dt { color: var(--muted); }
.recap__dates dd { font-weight: 700; text-align: right; }

.recap__lignes { display: grid; gap: 0.55rem; font-size: 0.92rem; transition: opacity 200ms ease; }
.is-loading .recap__lignes { opacity: 0.55; }
.recap__lignes li { display: flex; justify-content: space-between; gap: 1rem; }
.recap__lignes li span:last-child { flex: none; font-variant-numeric: tabular-nums; font-weight: 600; }
.recap__lignes .is-remise { color: var(--accent-text); }

.recap__vide { display: grid; gap: 0.6rem; }
.recap__vide span { height: 0.9rem; border-radius: 6px; background: linear-gradient(90deg, var(--surface-2), var(--line), var(--surface-2)); background-size: 200% 100%; animation: recap-shimmer 1.2s linear infinite; }
.recap__vide span:nth-child(2) { width: 70%; }
.recap__vide span:nth-child(3) { width: 45%; }
@keyframes recap-shimmer { to { background-position: -200% 0; } }

.recap__nudge { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; padding: 0.75rem 0.9rem; border: 1px dashed var(--accent); border-radius: 14px; font-size: 0.88rem; text-align: left; color: var(--text); transition: background-color 250ms ease; }
.recap__nudge strong { color: var(--accent-text); }
.recap__nudge:hover { background: color-mix(in oklch, var(--accent) 12%, transparent); }

.recap__total { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding-top: 1rem; border-top: 1px solid var(--line-strong); }
.recap__total span { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.recap__total strong { font-family: var(--font-display); font-size: clamp(1.6rem, 3vw, 2.1rem); letter-spacing: -0.03em; font-variant-numeric: tabular-nums; }
.recap__economies { margin-top: -0.6rem; font-size: 0.85rem; font-weight: 700; color: var(--accent-text); }
.recap__note { font-size: 0.8rem; color: var(--muted); }
.recap__infos { display: grid; gap: 0.35rem; font-size: 0.82rem; color: var(--muted); }
.recap__infos li::before { content: "✓ "; color: var(--accent-text); }

@media (prefers-reduced-motion: reduce) { .recap__vide span { animation: none; } }
</style>
