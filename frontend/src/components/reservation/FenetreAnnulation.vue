<template>
  <dialog ref="boite" class="annul" aria-labelledby="annul-titre" aria-describedby="annul-resume" @cancel.prevent="fermer" @click.self="fermer">
    <div class="annul__corps">
      <header class="annul__head">
        <div>
          <p class="annul__kicker">Réservation {{ reservation.reference }}</p>
          <h2 id="annul-titre">Annuler cette réservation ?</h2>
        </div>
        <button type="button" class="annul__fermer" aria-label="Fermer" :disabled="envoi" @click="fermer">×</button>
      </header>

      <div id="annul-resume" class="annul__resume">
        <p class="annul__vehicule">{{ reservation.vehicule?.nom }} · {{ dateHeure(reservation.debut) }}</p>

        <!-- Ce que le client récupère, affiché avant de confirmer -->
        <template v-if="!c.montant_paye">
          <p class="annul__verdict annul__verdict--ok">Annulation gratuite : aucun paiement n'a été effectué.</p>
        </template>
        <template v-else-if="c.gratuite">
          <p class="annul__verdict annul__verdict--ok">Annulation gratuite : vous êtes remboursé intégralement.</p>
          <p class="annul__ligne annul__ligne--total"><span>Remboursement</span><strong>{{ formatPrix(c.remboursement, "XOF") }}</strong></p>
        </template>
        <template v-else>
          <p class="annul__verdict">La période d'annulation gratuite s'est terminée le {{ dateHeure(c.limite_gratuite) }}.</p>
          <p class="annul__ligne"><span>Montant payé</span><span>{{ formatPrix(c.montant_paye, "XOF") }}</span></p>
          <p class="annul__ligne"><span>Frais d'annulation tardive</span><span>−{{ formatPrix(c.frais, "XOF") }}</span></p>
          <p class="annul__ligne annul__ligne--total"><span>Remboursement</span><strong>{{ formatPrix(c.remboursement, "XOF") }}</strong></p>
        </template>
        <p v-if="c.remboursement" class="annul__note">Sur le moyen de paiement utilisé, sous 3 à 7 jours ouvrés.</p>
      </div>

      <fieldset class="annul__motifs">
        <legend>Pourquoi annulez-vous ? <span>(facultatif)</span></legend>
        <label v-for="m in MOTIFS" :key="m" class="motif" :class="{ 'is-choisi': motif === m }">
          <input v-model="motif" type="radio" name="motif" :value="m" />{{ m }}
        </label>
      </fieldset>

      <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

      <div class="annul__actions">
        <button ref="garder" type="button" class="btn btn-primary" :disabled="envoi" @click="fermer">Garder ma réservation</button>
        <button type="button" class="btn annul__confirmer" :disabled="envoi" @click="confirmer">{{ envoi ? "Annulation…" : "Oui, annuler" }}</button>
      </div>
    </div>
  </dialog>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { reservations } from "../../api/reservations";
import { dateHeure, formatPrix } from "../../utils/format";

const props = defineProps({
  reservation: { type: Object, required: true },
  token: { type: String, default: "" },
});
const emit = defineEmits(["fermer", "annulee"]);

const MOTIFS = ["Changement de programme", "Erreur de dates", "J'ai trouvé une autre solution", "Autre raison"];

const boite = ref(null);
const garder = ref(null);
const motif = ref("");
const envoi = ref(false);
const erreur = ref("");
const c = computed(() => props.reservation.annulation || {});

async function confirmer() {
  envoi.value = true;
  erreur.value = "";
  try {
    const rep = await reservations.annuler(props.reservation.reference, props.token, motif.value);
    boite.value?.close();
    emit("annulee", rep);
  } catch (e) {
    erreur.value = e.champs?.annulation?.[0] || e.message || "L'annulation n'a pas abouti. Réessayez.";
  } finally {
    envoi.value = false;
  }
}

function fermer() {
  if (envoi.value) return;
  boite.value?.close();
  emit("fermer");
}

onMounted(() => {
  boite.value?.showModal();
  garder.value?.focus(); // le choix sûr a le focus : Entrée ne détruit rien
});
</script>

<style scoped>
.annul { width: min(500px, calc(100% - 1.5rem)); max-height: calc(100dvh - 1.5rem); margin: auto; padding: 0; border: 1px solid var(--line-strong); border-radius: 26px; background: var(--surface); color: var(--text); box-shadow: 0 40px 120px oklch(0 0 0 / 0.45); }
.annul::backdrop { background: oklch(0.1 0.01 255 / 0.6); backdrop-filter: blur(6px); }
.annul[open] { animation: annul-entree 340ms var(--ease-out); }
@keyframes annul-entree { from { opacity: 0; transform: translateY(20px) scale(0.98); } }
.annul__corps { display: grid; gap: 1.2rem; padding: clamp(1.2rem, 4vw, 1.8rem); }

.annul__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.annul__kicker { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.annul__head h2 { margin-top: 0.3rem; font-size: clamp(1.3rem, 4vw, 1.6rem); line-height: 1.15; }
.annul__fermer { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border: 1px solid var(--line-strong); border-radius: 50%; font-size: 1.4rem; line-height: 1; }

.annul__resume { display: grid; gap: 0.55rem; padding: 1rem 1.1rem; border-radius: 16px; background: var(--surface-2); }
.annul__vehicule { color: var(--muted); font-size: 0.9rem; }
.annul__verdict { font-weight: 700; line-height: 1.45; }
.annul__verdict--ok { color: oklch(0.72 0.16 150); }
:root[data-theme="light"] .annul__verdict--ok { color: oklch(0.45 0.14 150); }
.annul__ligne { display: flex; justify-content: space-between; gap: 1rem; font-size: 0.95rem; }
.annul__ligne--total { padding-top: 0.55rem; border-top: 1px solid var(--line); font-size: 1.05rem; }
.annul__ligne--total strong { font-family: var(--font-display); }
.annul__note { color: var(--muted); font-size: 0.85rem; }

.annul__motifs { display: flex; flex-wrap: wrap; gap: 0.5rem; padding: 0; border: 0; }
.annul__motifs legend { margin-bottom: 0.6rem; font-size: 0.9rem; font-weight: 700; }
.annul__motifs legend span { color: var(--muted); font-weight: 400; }
.motif { display: inline-flex; align-items: center; min-height: 40px; padding: 0 0.9rem; border: 1px solid var(--line-strong); border-radius: 999px; font-size: 0.88rem; cursor: pointer; transition: border-color 200ms ease, background-color 200ms ease; }
.motif input { position: absolute; opacity: 0; pointer-events: none; }
.motif.is-choisi { border-color: var(--accent); background: color-mix(in oklch, var(--accent) 16%, transparent); }
.motif:focus-within { outline: 2px solid var(--accent-text); outline-offset: 2px; }

.annul__actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.7rem; }
.annul__actions .btn { padding-inline: 0.9rem; white-space: nowrap; }
.annul__confirmer { border: 1px solid color-mix(in oklch, oklch(0.65 0.19 25) 60%, transparent); color: oklch(0.7 0.17 25); }
.annul__confirmer:hover:not(:disabled) { background: color-mix(in oklch, oklch(0.65 0.19 25) 14%, transparent); }
:root[data-theme="light"] .annul__confirmer { color: oklch(0.5 0.19 25); }

@media (max-width: 480px) { .annul__actions { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) { .annul[open] { animation: none; } }
</style>
