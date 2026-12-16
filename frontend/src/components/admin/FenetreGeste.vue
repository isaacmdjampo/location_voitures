<template>
  <dialog ref="boite" class="geste" aria-labelledby="geste-titre" @cancel.prevent="fermer" @click.self="fermer">
    <form class="geste__corps" novalidate @submit.prevent="valider">
      <header class="geste__head">
        <div>
          <p class="adm-kicker">{{ reservation.reference }} · {{ reservation.conducteur.prenom }} {{ reservation.conducteur.nom }}</p>
          <h2 id="geste-titre">{{ TITRES[geste] }}</h2>
        </div>
        <button type="button" class="geste__fermer" aria-label="Fermer" :disabled="envoi" @click="fermer">×</button>
      </header>

      <!-- Encaissement au comptoir -->
      <template v-if="geste === 'encaisser'">
        <p class="geste__montant"><span>Montant à encaisser</span><strong>{{ formatPrix(reservation.total, "XOF") }}</strong></p>
        <fieldset class="geste__choix">
          <legend>Moyen de paiement</legend>
          <label v-for="m in MOYENS_COMPTOIR" :key="m.code" class="choix" :class="{ 'is-choisi': methode === m.code }">
            <input v-model="methode" type="radio" name="methode" :value="m.code" />{{ m.nom }}
          </label>
        </fieldset>
        <p v-if="champs.methode" class="form-field__error">{{ champs.methode[0] }}</p>
        <label class="form-field">
          <span>Note (facultatif)</span>
          <input v-model="note" type="text" maxlength="180" placeholder="N° de transaction, reçu TPE…" />
        </label>
        <p class="geste__info">La réservation passe en « Confirmée » et le client reçoit sa confirmation par e-mail.</p>
      </template>

      <!-- État des lieux : départ ou retour -->
      <template v-else-if="geste === 'demarrer' || geste === 'terminer'">
        <p class="geste__info">{{ reservation.vehicule?.nom }} · {{ reservation.vehicule_admin?.immatriculation }}</p>
        <label class="form-field" :class="{ 'has-error': champs.km }">
          <span>Kilométrage au compteur</span>
          <input ref="premierChamp" v-model.number="km" type="number" inputmode="numeric" min="0" step="1" required :aria-invalid="Boolean(champs.km)" :aria-describedby="champs.km ? 'geste-km-err' : 'geste-km-aide'" />
          <small v-if="champs.km" id="geste-km-err" class="form-field__error">{{ champs.km[0] }}</small>
          <small v-else id="geste-km-aide" class="form-field__hint">{{ aideKm }}</small>
        </label>
        <fieldset class="geste__choix geste__carburant">
          <legend>Niveau de carburant</legend>
          <label v-for="(n, i) in NIVEAUX" :key="i" class="choix" :class="{ 'is-choisi': carburant === i }">
            <input v-model.number="carburant" type="radio" name="carburant" :value="i" />
            <span class="jauge" aria-hidden="true"><span :style="{ '--n': i / 4 }"></span></span>{{ n }}
          </label>
        </fieldset>
        <p v-if="champs.carburant" class="form-field__error">{{ champs.carburant[0] }}</p>
        <label class="form-field">
          <span>Remarques (rayures, propreté, accessoires…)</span>
          <textarea v-model="remarques" maxlength="1000" rows="3"></textarea>
        </label>
      </template>

      <!-- Annulation par l'agence -->
      <template v-else-if="geste === 'annuler'">
        <label class="form-field" :class="{ 'has-error': champs.motif }">
          <span>Motif (envoyé au client)</span>
          <textarea ref="premierChamp" v-model="motif" maxlength="180" rows="3" required placeholder="Ex. : véhicule immobilisé suite à une panne." :aria-invalid="Boolean(champs.motif)"></textarea>
          <small v-if="champs.motif" class="form-field__error">{{ champs.motif[0] }}</small>
        </label>
        <fieldset v-if="paye" class="geste__choix geste__choix--col">
          <legend>Remboursement</legend>
          <label class="choix" :class="{ 'is-choisi': rembourser === true }">
            <input v-model="rembourser" type="radio" name="rembourser" :value="true" />Rembourser intégralement {{ formatPrix(paye, "XOF") }}
          </label>
          <label class="choix" :class="{ 'is-choisi': rembourser === false }">
            <input v-model="rembourser" type="radio" name="rembourser" :value="false" />Ne pas rembourser (client non venu, faute du client…)
          </label>
        </fieldset>
        <p v-else class="geste__info">Aucun paiement n'a été reçu : rien à rembourser.</p>
      </template>

      <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

      <div class="geste__actions">
        <button type="button" class="adm-btn" :disabled="envoi" @click="fermer">Retour</button>
        <button type="submit" class="adm-btn" :class="geste === 'annuler' ? 'adm-btn--danger' : 'adm-btn--plein'" :disabled="envoi">
          {{ envoi ? "Enregistrement…" : BOUTONS[geste] }}
        </button>
      </div>
    </form>
  </dialog>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from "vue";
import { admin, MOYENS_COMPTOIR } from "../../api/admin";
import { formatNombre, formatPrix } from "../../utils/format";

const props = defineProps({
  reservation: { type: Object, required: true },
  geste: { type: String, required: true }, // encaisser | demarrer | terminer | annuler
});
const emit = defineEmits(["fermer", "fait"]);

const TITRES = { encaisser: "Encaisser au comptoir", demarrer: "Remise des clés", terminer: "Retour du véhicule", annuler: "Annuler la réservation" };
const BOUTONS = { encaisser: "Confirmer l'encaissement", demarrer: "Démarrer la location", terminer: "Clôturer la location", annuler: "Annuler la réservation" };
const NIVEAUX = ["Vide", "1/4", "1/2", "3/4", "Plein"];

const r = props.reservation;
const boite = ref(null);
const premierChamp = ref(null);
const envoi = ref(false);
const erreur = ref("");
const champs = ref({});

const methode = ref("especes");
const note = ref("");
const km = ref(props.geste === "terminer" ? null : r.vehicule_admin?.kilometrage ?? null);
const carburant = ref(props.geste === "terminer" ? null : 4);
const remarques = ref("");
const motif = ref("");
const paye = computed(() => r.annulation?.montant_paye || 0);
const rembourser = ref(true);

const aideKm = computed(() => {
  if (props.geste === "terminer" && r.etat_des_lieux?.km_depart != null) {
    return `Au départ : ${formatNombre(r.etat_des_lieux.km_depart)} km${r.km_inclus ? ` · ${formatNombre(r.km_inclus)} km inclus` : ""}`;
  }
  return r.vehicule_admin?.kilometrage != null ? `Dernier relevé : ${formatNombre(r.vehicule_admin.kilometrage)} km` : "";
});

async function valider() {
  erreur.value = "";
  champs.value = {};
  // Contrôles immédiats, avant d'appeler le serveur
  if ((props.geste === "demarrer" || props.geste === "terminer")) {
    if (km.value === null || km.value === "" || km.value < 0) champs.value.km = ["Relevez le kilométrage au compteur."];
    if (carburant.value === null) champs.value.carburant = ["Indiquez le niveau de carburant."];
  }
  if (props.geste === "annuler" && motif.value.trim().length < 3) champs.value.motif = ["Indiquez le motif : il est envoyé au client."];
  if (Object.keys(champs.value).length) return;

  envoi.value = true;
  try {
    const etat = { km: km.value, carburant: carburant.value, remarques: remarques.value.trim() || null };
    const rep = {
      encaisser: () => admin.encaisser(r.reference, methode.value, note.value.trim()),
      demarrer: () => admin.demarrer(r.reference, etat),
      terminer: () => admin.terminer(r.reference, etat),
      annuler: () => admin.annuler(r.reference, motif.value.trim(), paye.value ? rembourser.value : false),
    }[props.geste];
    const resultat = await rep();
    boite.value?.close();
    emit("fait", resultat);
  } catch (e) {
    champs.value = e.champs || {};
    const general = e.champs?.action?.[0] || e.champs?.annulation?.[0];
    erreur.value = general || (Object.keys(champs.value).length ? "" : e.message || "L'opération n'a pas abouti.");
  } finally {
    envoi.value = false;
  }
}

function fermer() {
  if (envoi.value) return;
  boite.value?.close();
  emit("fermer");
}

onMounted(async () => {
  boite.value?.showModal();
  await nextTick();
  premierChamp.value?.focus();
});
</script>

<style scoped>
.geste { width: min(520px, calc(100% - 1.5rem)); max-height: calc(100dvh - 1.5rem); margin: auto; padding: 0; border: 1px solid var(--line-strong); border-radius: 24px; background: var(--surface); color: var(--text); box-shadow: 0 40px 120px oklch(0 0 0 / 0.45); }
.geste::backdrop { background: oklch(0.1 0.01 255 / 0.6); backdrop-filter: blur(6px); }
.geste[open] { animation: geste-entree 320ms var(--ease-out); }
@keyframes geste-entree { from { opacity: 0; transform: translateY(18px) scale(0.98); } }
.geste__corps { display: grid; gap: 1.1rem; padding: clamp(1.1rem, 4vw, 1.6rem); }
.geste__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.geste__head h2 { margin-top: 0.3rem; font-size: clamp(1.25rem, 4vw, 1.5rem); line-height: 1.15; }
.geste__fermer { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border: 1px solid var(--line-strong); border-radius: 50%; font-size: 1.4rem; line-height: 1; }
.geste__montant { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: 0.9rem 1rem; border-radius: 14px; background: var(--surface-2); }
.geste__montant strong { font-family: var(--font-display); font-size: 1.4rem; }
.geste__info { color: var(--muted); font-size: 0.88rem; }

.geste__choix { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0; padding: 0; border: 0; }
.geste__choix legend { margin-bottom: 0.5rem; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.geste__choix--col { display: grid; }
.choix { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 44px; padding: 0 0.95rem; border: 1px solid var(--line-strong); border-radius: 12px; font-size: 0.9rem; cursor: pointer; transition: border-color 200ms ease, background-color 200ms ease; }
.choix input { position: absolute; opacity: 0; pointer-events: none; }
.choix.is-choisi { border-color: var(--accent); background: color-mix(in oklch, var(--accent) 16%, transparent); }
.choix:focus-within { outline: 2px solid var(--accent-text); outline-offset: 2px; }
.geste__carburant .choix { flex: 1 1 0; flex-direction: column; justify-content: center; gap: 0.3rem; min-width: 58px; padding: 0.5rem 0.3rem; font-size: 0.8rem; }
.jauge { display: block; width: 28px; height: 6px; overflow: hidden; border-radius: 3px; background: var(--surface-2); }
.jauge span { display: block; width: calc(var(--n) * 100%); height: 100%; background: var(--accent); }

.geste__actions { display: flex; justify-content: flex-end; gap: 0.6rem; }
@media (max-width: 480px) { .geste__actions { display: grid; grid-template-columns: 1fr; } .geste__actions .adm-btn:last-child { order: -1; } }
@media (prefers-reduced-motion: reduce) { .geste[open] { animation: none; } }
</style>
