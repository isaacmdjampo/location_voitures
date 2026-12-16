<template>
  <article class="resa" :class="`resa--${etat.ton}`">
    <router-link :to="lien" class="resa__lien" :aria-label="`Réservation ${r.reference}, ${r.vehicule?.nom}`">
      <div class="resa__photo">
        <img v-if="r.vehicule?.photo" :src="r.vehicule.photo" :alt="''" loading="lazy" decoding="async" />
      </div>
      <div class="resa__corps">
        <p class="resa__haut">
          <span class="pastille" :class="`pastille--${etat.ton}`">{{ etat.texte }}</span>
          <span class="resa__ref">{{ r.reference }}</span>
        </p>
        <h3 class="resa__nom">{{ r.vehicule?.nom }}</h3>
        <p class="resa__dates">{{ dateHeure(r.debut) }} <span aria-hidden="true">→</span><span class="sr-only">au</span> {{ dateHeure(r.fin) }}</p>
        <p class="resa__lieu">{{ r.livraison ? `Livraison : ${r.adresse_livraison}` : r.agence_depart?.nom }}</p>
      </div>
      <div class="resa__droite">
        <p class="resa__prix">{{ formatPrix(r.total) }}</p>
        <p class="resa__quand">{{ sousTitre }}</p>
        <span class="resa__fleche" aria-hidden="true">→</span>
      </div>
    </router-link>
  </article>
</template>

<script setup>
import { computed } from "vue";
import { dateHeure, etatReservation, formatPrix, quand } from "../../utils/format";

const props = defineProps({ r: { type: Object, required: true } });
const etat = computed(() => etatReservation(props.r));
const lien = computed(() => ({ name: "MaReservation", params: { reference: props.r.reference } }));
const sousTitre = computed(() => {
  const r = props.r;
  if (etat.value.texte === "À payer") return "Paiement en attente";
  if (["annulee", "refusee", "terminee"].includes(r.statut) || etat.value.texte === "Terminée") return `${r.nb_jours} jour${r.nb_jours > 1 ? "s" : ""}`;
  if (r.statut === "en_cours") return `Retour ${quand(r.fin).toLowerCase()}`;
  return `Départ ${quand(r.debut).toLowerCase()}`;
});
</script>

<style scoped>
.resa__lien { display: grid; grid-template-columns: 132px 1fr auto; gap: 1.2rem; align-items: center; padding: 0.8rem 1.2rem 0.8rem 0.8rem; border: 1px solid var(--line); border-radius: 20px; background: var(--surface); transition: border-color 250ms ease, transform 250ms var(--ease-out); }
.resa__lien:hover { border-color: var(--accent); transform: translateY(-2px); }
.resa__lien:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 3px; }
.resa__photo { aspect-ratio: 4 / 3; overflow: hidden; border-radius: 14px; background: var(--surface-2); }
.resa__photo img { width: 100%; height: 100%; object-fit: cover; }
.resa__corps { display: grid; gap: 0.3rem; min-width: 0; }
.resa__haut { display: flex; flex-wrap: wrap; align-items: center; gap: 0.6rem; }
.resa__ref { font-family: var(--font-display); font-size: 0.8rem; letter-spacing: 0.08em; color: var(--muted); }
.resa__nom { font-family: var(--font-display); font-size: 1.2rem; line-height: 1.2; }
.resa__dates { font-size: 0.92rem; }
.resa__lieu { overflow: hidden; color: var(--muted); font-size: 0.85rem; text-overflow: ellipsis; white-space: nowrap; }
.resa__droite { display: grid; justify-items: end; gap: 0.2rem; }
.resa__prix { font-family: var(--font-display); font-size: 1.1rem; white-space: nowrap; }
.resa__quand { color: var(--muted); font-size: 0.85rem; white-space: nowrap; }
.resa__fleche { margin-top: 0.3rem; color: var(--accent-text); transition: transform 250ms var(--ease-out); }
.resa__lien:hover .resa__fleche { transform: translateX(4px); }
.resa--rouge .resa__photo img, .resa--gris .resa__photo img { filter: grayscale(0.7); opacity: 0.8; }

@media (max-width: 640px) {
  .resa__lien { grid-template-columns: 88px 1fr; }
  .resa__droite { grid-column: 1 / -1; grid-template-columns: 1fr auto; align-items: center; justify-items: start; padding-top: 0.6rem; border-top: 1px solid var(--line); }
  .resa__fleche { display: none; }
}
@media (prefers-reduced-motion: reduce) {
  .resa__lien, .resa__fleche { transition: none; }
  .resa__lien:hover { transform: none; }
}
</style>
