<template>
  <dialog ref="boite" class="paie" aria-labelledby="paie-titre" @cancel.prevent="fermer" @click.self="fermer">
    <div class="paie__corps">
      <header class="paie__head">
        <div>
          <p class="paie__kicker">Paiement sécurisé · {{ reservation.reference }}</p>
          <h2 id="paie-titre">{{ titre }}</h2>
        </div>
        <button type="button" class="paie__fermer" aria-label="Fermer" :disabled="etape === 'traitement'" @click="fermer">×</button>
      </header>

      <p class="paie__montant"><span>À payer</span><strong>{{ formatPrix(reservation.total, "XOF") }}</strong></p>
      <p v-if="demo" class="paie__demo" role="note"><strong>Démo</strong> {{ demo }}</p>
      <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

      <Transition name="paie-etape" mode="out-in">
        <!-- Choix du moyen -->
        <form v-if="etape === 'choix'" key="choix" class="paie__form" novalidate @submit.prevent="lancer">
          <fieldset class="moyens">
            <legend class="sr-only">Moyen de paiement</legend>
            <label v-for="m in moyens" :key="m.code" class="moyen" :class="[`moyen--${m.code}`, { 'is-on': methode === m.code }]">
              <input v-model="methode" type="radio" name="methode" :value="m.code" />
              <span class="moyen__logo" aria-hidden="true">{{ SIGLES[m.code] }}</span>
              <span class="moyen__nom">{{ m.nom }}</span>
            </label>
          </fieldset>

          <label v-if="moyenChoisi && moyenChoisi.parcours !== 'carte'" class="form-field" :class="{ 'has-error': champs.telephone }">
            <span>Numéro {{ moyenChoisi.nom }}</span>
            <input v-model.trim="telephone" type="tel" inputmode="tel" autocomplete="tel" :placeholder="`${moyenChoisi.prefixes?.[0] || '07'} 00 00 00 00`" />
            <span v-if="champs.telephone" class="form-field__error" role="alert">{{ champs.telephone }}</span>
            <span v-else class="form-field__hint">Numéro qui commence par {{ moyenChoisi.prefixes?.join(", ") }}.</span>
          </label>

          <button type="submit" class="btn btn-primary paie__go" :disabled="!methode || envoi">
            {{ envoi ? "Connexion à l'opérateur…" : moyenChoisi?.parcours === "carte" ? "Continuer vers la carte" : `Payer ${formatPrix(reservation.total, "XOF")}` }}
          </button>
        </form>

        <!-- Orange Money : code généré sur le téléphone -->
        <form v-else-if="etape === 'code'" key="code" class="paie__form" novalidate @submit.prevent="valider({ code })">
          <p class="paie__consigne">{{ message }}</p>
          <label class="form-field" :class="{ 'has-error': champs.code }">
            <span>Code de paiement</span>
            <input ref="champCode" v-model="code" class="paie__code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="4" pattern="\d{4}" placeholder="••••" />
            <span v-if="champs.code" class="form-field__error" role="alert">{{ champs.code }}</span>
          </label>
          <button type="submit" class="btn btn-primary paie__go" :disabled="code.length !== 4">Valider le paiement</button>
          <button type="button" class="form-link" @click="recommencer">Changer de moyen de paiement</button>
        </form>

        <!-- MTN, Moov, Wave : validation sur le téléphone -->
        <div v-else-if="etape === 'telephone'" key="telephone" class="paie__form">
          <div class="telephone" aria-hidden="true"><span></span><span></span><span></span></div>
          <p class="paie__consigne" role="status">{{ message }}</p>
          <button type="button" class="btn btn-primary paie__go" @click="valider()">J'ai validé sur mon téléphone</button>
          <button type="button" class="form-link" @click="recommencer">Changer de moyen de paiement</button>
        </div>

        <!-- Carte -->
        <form v-else-if="etape === 'carte'" key="carte" class="paie__form" novalidate @submit.prevent="valider({ numero: carte.numero, expiration: carte.expiration, cvc: carte.cvc, titulaire: carte.titulaire })">
          <label class="form-field" :class="{ 'has-error': champs.numero }">
            <span>Numéro de carte <em class="paie__marque">{{ marque }}</em></span>
            <input :value="carte.numero" type="text" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456" maxlength="23" @input="formaterNumero" />
            <span v-if="champs.numero" class="form-field__error" role="alert">{{ champs.numero }}</span>
          </label>
          <div class="form-row paie__ligne">
            <label class="form-field" :class="{ 'has-error': champs.expiration }">
              <span>Expiration</span>
              <input :value="carte.expiration" type="text" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="5" @input="formaterExpiration" />
              <span v-if="champs.expiration" class="form-field__error" role="alert">{{ champs.expiration }}</span>
            </label>
            <label class="form-field" :class="{ 'has-error': champs.cvc }">
              <span>Cryptogramme</span>
              <input v-model="carte.cvc" type="text" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4" />
              <span v-if="champs.cvc" class="form-field__error" role="alert">{{ champs.cvc }}</span>
            </label>
          </div>
          <label class="form-field">
            <span>Nom sur la carte</span>
            <input v-model.trim="carte.titulaire" type="text" autocomplete="cc-name" />
          </label>
          <button type="submit" class="btn btn-primary paie__go">Payer {{ formatPrix(reservation.total, "XOF") }}</button>
          <button type="button" class="form-link" @click="recommencer">Changer de moyen de paiement</button>
        </form>

        <!-- Traitement -->
        <div v-else-if="etape === 'traitement'" key="traitement" class="paie__attente" role="status">
          <span class="paie__spinner" aria-hidden="true"></span>
          <p>Paiement en cours… ne fermez pas cette fenêtre.</p>
        </div>

        <!-- Réussite -->
        <div v-else key="succes" class="paie__succes" role="status">
          <svg viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" /><path d="M15 27l7 7 15-16" /></svg>
          <p class="paie__bravo">Paiement reçu !</p>
          <p>Votre réservation est confirmée. Un reçu est disponible sur la page de votre réservation.</p>
          <button type="button" class="btn btn-primary paie__go" @click="terminer">Voir ma réservation</button>
        </div>
      </Transition>

      <p class="paie__securite">🔒 Le montant est calculé par Locavia. Vos codes et votre carte ne sont jamais conservés.</p>
    </div>
  </dialog>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from "vue";
import { paiements } from "../../api/reservations";
import { formatPrix } from "../../utils/format";

const props = defineProps({
  reservation: { type: Object, required: true },
  token: { type: String, default: "" },
  moyens: { type: Array, default: () => [] },
});
const emit = defineEmits(["fermer", "paye"]);

const SIGLES = { orange_money: "OM", mtn_momo: "MoMo", moov_money: "Moov", wave: "Wave", carte: "CB" };

const boite = ref(null);
const champCode = ref(null);
const etape = ref("choix"); // choix → code | telephone | carte → traitement → succes
const methode = ref("");
const telephone = ref("");
const code = ref("");
const carte = reactive({ numero: "", expiration: "", cvc: "", titulaire: "" });
const paiement = ref(null);
const message = ref("");
const demo = ref("");
const erreur = ref("");
const champs = reactive({});
const envoi = ref(false);
let resultat = null;

const moyenChoisi = computed(() => props.moyens.find((m) => m.code === methode.value));
const titre = computed(() => ({
  choix: "Comment souhaitez-vous payer ?",
  code: "Code Orange Money",
  telephone: "Validez sur votre téléphone",
  carte: "Carte bancaire",
  traitement: "Un instant…",
  succes: "C'est confirmé",
}[etape.value]));
const marque = computed(() => {
  const n = carte.numero.replace(/\D/g, "");
  if (/^4/.test(n)) return "Visa";
  if (/^(5[1-5]|2[2-7])/.test(n)) return "Mastercard";
  return "";
});

// Pré-remplit le numéro du conducteur s'il correspond à l'opérateur choisi.
function numeroConducteur() {
  const n = String(props.reservation.conducteur?.telephone || "").replace(/\D/g, "").replace(/^(00)?225(?=\d{10}$)/, "");
  return n.length === 10 ? n.replace(/(\d{2})(?=\d)/g, "$1 ") : "";
}

function effacerErreurs() {
  erreur.value = "";
  Object.keys(champs).forEach((k) => delete champs[k]);
}

function montrerErreur(e) {
  const liste = e.champs || {};
  Object.entries(liste).forEach(([k, v]) => { champs[k] = Array.isArray(v) ? v[0] : v; });
  // Erreur sans champ visible à l'écran : message général.
  const visibles = ["telephone", "code", "numero", "expiration", "cvc"];
  const generale = Object.entries(champs).find(([k]) => !visibles.includes(k));
  erreur.value = generale ? generale[1] : Object.keys(liste).length ? "" : e.message || "Le paiement n'a pas abouti. Réessayez.";
}

async function lancer() {
  effacerErreurs();
  envoi.value = true;
  try {
    const r = await paiements.initier(props.reservation.reference, props.token, {
      methode: methode.value,
      telephone: moyenChoisi.value?.parcours === "carte" ? null : telephone.value,
    });
    paiement.value = r.paiement;
    message.value = r.message;
    demo.value = r.paiement.demo || "";
    etape.value = r.paiement.etape;
    if (etape.value === "code") nextTick(() => champCode.value?.focus());
  } catch (e) {
    montrerErreur(e);
  } finally {
    envoi.value = false;
  }
}

async function valider(saisie = {}) {
  effacerErreurs();
  const retour = etape.value;
  etape.value = "traitement";
  try {
    const [r] = await Promise.all([
      paiements.confirmer(paiement.value.reference, props.token, saisie),
      new Promise((ok) => setTimeout(ok, 900)), // laisse le temps de lire « Paiement en cours »
    ]);
    resultat = r.data;
    etape.value = "succes";
  } catch (e) {
    etape.value = retour;
    montrerErreur(e);
    // Demande refusée par l'opérateur : il faut en relancer une.
    if (champs.paiement || (retour === "telephone" && !Object.keys(champs).length)) recommencer(false);
  }
}

function recommencer(effacer = true) {
  if (effacer) effacerErreurs();
  etape.value = "choix";
  code.value = "";
  demo.value = "";
}

function formaterNumero(e) {
  const n = e.target.value.replace(/\D/g, "").slice(0, 19);
  carte.numero = n.replace(/(\d{4})(?=\d)/g, "$1 ");
  e.target.value = carte.numero;
}

function formaterExpiration(e) {
  const n = e.target.value.replace(/\D/g, "").slice(0, 4);
  carte.expiration = n.length > 2 ? `${n.slice(0, 2)}/${n.slice(2)}` : n;
  e.target.value = carte.expiration;
}

function fermer() {
  if (etape.value === "traitement") return;
  if (etape.value === "succes") return terminer();
  boite.value?.close();
  emit("fermer");
}

function terminer() {
  boite.value?.close();
  emit("paye", resultat);
}

onMounted(() => {
  telephone.value = numeroConducteur();
  boite.value?.showModal();
});
</script>

<style scoped>
.paie { width: min(520px, calc(100% - 1.5rem)); max-height: calc(100dvh - 1.5rem); margin: auto; padding: 0; border: 1px solid var(--line-strong); border-radius: 26px; background: var(--surface); color: var(--text); box-shadow: 0 40px 120px oklch(0 0 0 / 0.45); }
.paie::backdrop { background: oklch(0.1 0.01 255 / 0.6); backdrop-filter: blur(6px); }
.paie[open] { animation: paie-entree 380ms var(--ease-out); }
@keyframes paie-entree { from { opacity: 0; transform: translateY(24px) scale(0.98); } }
.paie__corps { display: grid; gap: 1.1rem; padding: clamp(1.2rem, 4vw, 1.8rem); }

.paie__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.paie__kicker { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--accent-text); }
.paie__head h2 { margin-top: 0.3rem; font-size: clamp(1.3rem, 4vw, 1.6rem); line-height: 1.15; }
.paie__fermer { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border: 1px solid var(--line-strong); border-radius: 50%; font-size: 1.4rem; line-height: 1; }
.paie__fermer:hover:not(:disabled) { border-color: var(--accent); }

.paie__montant { display: flex; align-items: baseline; justify-content: space-between; padding: 0.9rem 1.1rem; border-radius: 16px; background: var(--surface-2); }
.paie__montant span { font-size: 0.72rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.paie__montant strong { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; }
.paie__demo { padding: 0.7rem 0.9rem; border: 1px dashed var(--accent); border-radius: 12px; font-size: 0.84rem; line-height: 1.5; }
.paie__demo strong { margin-right: 0.4rem; padding: 0.1rem 0.45rem; border-radius: 6px; background: var(--accent); color: var(--accent-ink); font-size: 0.7rem; text-transform: uppercase; }

.paie__form { display: grid; gap: 1rem; }
.paie__go { width: 100%; justify-content: center; }
.paie__form .form-link { justify-self: center; }
.paie__consigne { line-height: 1.6; }
.paie__ligne { grid-template-columns: 1fr 1fr; }
.paie__marque { float: right; font-style: normal; color: var(--accent-text); letter-spacing: 0.06em; }
.paie__code { font-family: var(--font-display); font-size: 1.8rem !important; letter-spacing: 0.6em; text-align: center; }

.moyens { display: grid; grid-template-columns: repeat(auto-fit, minmax(88px, 1fr)); gap: 0.6rem; border: 0; padding: 0; margin: 0; }
.moyen { position: relative; display: grid; justify-items: center; gap: 0.45rem; padding: 0.9rem 0.4rem; border: 1px solid var(--line-strong); border-radius: 16px; cursor: pointer; transition: border-color 200ms ease, transform 200ms var(--ease-out); }
.moyen:hover { transform: translateY(-2px); }
.moyen input { position: absolute; opacity: 0; pointer-events: none; }
.moyen:has(input:focus-visible) { outline: 2px solid var(--accent); outline-offset: 2px; }
.moyen.is-on { border-color: var(--accent); box-shadow: inset 0 0 0 1px var(--accent); }
.moyen__logo { display: grid; width: 48px; height: 48px; place-items: center; border-radius: 14px; font-size: 0.78rem; font-weight: 900; letter-spacing: -0.02em; color: #fff; }
.moyen__nom { font-size: 0.78rem; font-weight: 700; text-align: center; }
.moyen--orange_money .moyen__logo { background: #ff7900; color: #111; }
.moyen--mtn_momo .moyen__logo { background: #ffcc00; color: #111; }
.moyen--moov_money .moyen__logo { background: #0066b3; }
.moyen--wave .moyen__logo { background: #1dc8ff; color: #07263a; }
.moyen--carte .moyen__logo { background: linear-gradient(135deg, var(--color-ink-3), var(--color-ink)); }

.telephone { position: relative; display: grid; width: 74px; height: 120px; margin: 0.4rem auto; place-items: center; border: 3px solid var(--text); border-radius: 16px; }
.telephone span { position: absolute; inset: 50% auto auto 50%; width: 20px; height: 20px; border-radius: 50%; background: var(--accent); transform: translate(-50%, -50%); animation: onde 1.8s ease-out infinite; }
.telephone span:nth-child(2) { animation-delay: 0.6s; }
.telephone span:nth-child(3) { animation-delay: 1.2s; }
@keyframes onde { from { opacity: 0.9; transform: translate(-50%, -50%) scale(0.6); } to { opacity: 0; transform: translate(-50%, -50%) scale(3.4); } }

.paie__attente { display: grid; justify-items: center; gap: 1rem; padding: 1.5rem 0; text-align: center; }
.paie__spinner { width: 46px; height: 46px; border: 3px solid var(--line-strong); border-top-color: var(--accent); border-radius: 50%; animation: tourne 800ms linear infinite; }
@keyframes tourne { to { transform: rotate(360deg); } }

.paie__succes { display: grid; justify-items: center; gap: 0.7rem; padding: 0.6rem 0; text-align: center; }
.paie__succes svg { width: 72px; height: 72px; }
.paie__succes circle { fill: none; stroke: var(--accent); stroke-width: 2; stroke-dasharray: 151; stroke-dashoffset: 151; animation: trace 700ms var(--ease-out) forwards; }
.paie__succes path { fill: none; stroke: var(--accent-text); stroke-width: 3.5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 40; stroke-dashoffset: 40; animation: trace 450ms 550ms var(--ease-out) forwards; }
@keyframes trace { to { stroke-dashoffset: 0; } }
.paie__bravo { font-family: var(--font-display); font-size: 1.5rem; font-weight: 700; }
.paie__succes p:not(.paie__bravo) { color: var(--muted); line-height: 1.5; }
.paie__securite { font-size: 0.78rem; color: var(--muted); text-align: center; }

.paie-etape-enter-active, .paie-etape-leave-active { transition: opacity 200ms ease, transform 260ms var(--ease-out); }
.paie-etape-enter-from { opacity: 0; transform: translateX(20px); }
.paie-etape-leave-to { opacity: 0; transform: translateX(-20px); }

@media (prefers-reduced-motion: reduce) {
  .paie[open], .telephone span, .paie__succes circle, .paie__succes path { animation: none; stroke-dashoffset: 0; }
  .telephone span { opacity: 0.6; }
  .paie__spinner { animation-duration: 2.4s; }
  .paie-etape-enter-active, .paie-etape-leave-active { transition: opacity 150ms ease; transform: none; }
  .moyen:hover { transform: none; }
}
</style>
