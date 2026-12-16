<template>
  <section class="adm fiche" data-motion="manual">
    <router-link :to="retour" class="adm-lien fiche__retour">← Réservations</router-link>

    <p v-if="erreur" class="form-alert form-alert--error" role="alert">
      {{ erreur }} <button v-if="erreurStatut !== 404" type="button" class="form-link" @click="charger()">Réessayer</button>
    </p>

    <div v-if="!r && !erreur" class="fiche__chargement" aria-busy="true" aria-label="Chargement de la réservation">
      <span class="adm-squelette" style="height: 120px"></span>
      <span class="adm-squelette" style="height: 340px"></span>
    </div>

    <template v-if="r">
      <!-- En-tête : qui, quoi, état, gestes possibles -->
      <header class="fiche__tete">
        <div class="fiche__ident">
          <p class="adm-kicker">{{ r.mode === "location" ? "Location immédiate" : "Réservation" }} · {{ r.reference }}</p>
          <h1 class="adm-tete__titre">{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</h1>
          <p class="fiche__sous">
            <span class="pastille" :class="`pastille--${etat.ton}`">{{ etat.texte }}</span>
            <span>{{ r.vehicule?.nom }} · {{ r.nb_jours }} jour{{ r.nb_jours > 1 ? "s" : "" }} · {{ formatPrix(r.total, "XOF") }}</span>
          </p>
        </div>
        <div v-if="gestes.length" class="fiche__actions">
          <button v-for="g in gestes" :key="g.cle" type="button" class="adm-btn" :class="g.classe" @click="geste = g.cle">{{ g.libelle }}</button>
        </div>
      </header>

      <p v-if="r.en_retard" class="fiche__alerte" role="status">
        <strong>{{ r.statut === "en_cours" ? "Retour en retard" : "Le client ne s'est pas présenté" }}</strong>
        {{ r.statut === "en_cours" ? `: retour prévu ${dateHeure(r.fin)}.` : `: départ prévu ${dateHeure(r.debut)}.` }}
        <a v-if="r.conducteur.telephone" :href="`tel:${r.conducteur.telephone}`">Appeler le client</a>
      </p>

      <!-- Chronologie -->
      <ol class="frise" aria-label="Chronologie">
        <li v-for="e in frise" :key="e.cle" class="frise__etape" :class="`is-${e.etat}`">
          <span class="frise__point" aria-hidden="true"></span>
          <span class="frise__nom">{{ e.nom }}</span>
          <span class="frise__date">{{ e.date ? dateHeure(e.date) : "—" }}</span>
          <span v-if="e.etat === 'prevu'" class="sr-only">(prévu)</span>
        </li>
      </ol>

      <div class="fiche__grille">
        <div class="fiche__col">
          <!-- Location -->
          <section class="adm-carte" aria-labelledby="f-location">
            <h2 id="f-location" class="adm-carte__titre">Location</h2>
            <dl class="infos">
              <div><dt>Départ</dt><dd>{{ dateHeure(r.debut) }}</dd><dd class="infos__sec">{{ r.livraison ? `Livraison : ${r.adresse_livraison}` : r.agence_depart?.nom }}</dd></div>
              <div><dt>Retour</dt><dd>{{ dateHeure(r.fin) }}</dd><dd class="infos__sec">{{ r.recuperation ? `Récupération : ${r.adresse_recuperation}` : r.agence_retour?.nom }}</dd></div>
              <div><dt>Chauffeur</dt><dd>{{ r.avec_chauffeur ? "Oui, avec chauffeur" : "Non" }}</dd></div>
              <div><dt>Protection</dt><dd>{{ r.assurance?.nom || "Aucune" }}</dd><dd v-if="r.assurance" class="infos__sec">Franchise {{ formatPrix(r.assurance.franchise, "XOF") }}</dd></div>
              <div><dt>Kilométrage inclus</dt><dd>{{ r.km_inclus ? `${formatNombre(r.km_inclus)} km` : "Illimité" }}</dd></div>
              <div><dt>Caution</dt><dd>{{ formatPrix(r.caution, "XOF") }}</dd></div>
              <div v-if="r.extras?.length" class="infos__large"><dt>Options</dt><dd>{{ r.extras.map((e) => (e.quantite > 1 ? `${e.nom} ×${e.quantite}` : e.nom)).join(" · ") }}</dd></div>
              <div v-if="r.code_promo"><dt>Code promo</dt><dd>{{ r.code_promo }}</dd></div>
            </dl>
          </section>

          <!-- État des lieux -->
          <section v-if="edl.km_depart !== null" class="adm-carte" aria-labelledby="f-edl">
            <h2 id="f-edl" class="adm-carte__titre">État des lieux</h2>
            <div class="edl">
              <div class="edl__col">
                <p class="adm-kicker">Départ · {{ dateHeure(r.prise_en_charge_le) }}</p>
                <p><strong>{{ formatNombre(edl.km_depart) }} km</strong> · carburant {{ NIVEAUX[edl.carburant_depart] }}</p>
                <p v-if="edl.remarques_depart" class="edl__rem">{{ edl.remarques_depart }}</p>
              </div>
              <div v-if="edl.km_retour !== null" class="edl__col">
                <p class="adm-kicker">Retour · {{ dateHeure(r.restituee_le) }}</p>
                <p><strong>{{ formatNombre(edl.km_retour) }} km</strong> · carburant {{ NIVEAUX[edl.carburant_retour] }}</p>
                <p v-if="edl.remarques_retour" class="edl__rem">{{ edl.remarques_retour }}</p>
              </div>
            </div>
            <p v-if="edl.km_parcourus !== null" class="edl__bilan" :class="{ 'is-depasse': depassement > 0 }">
              {{ formatNombre(edl.km_parcourus) }} km parcourus<template v-if="depassement > 0"> · {{ formatNombre(depassement) }} km au-delà du forfait</template>
            </p>
          </section>

          <!-- Montants -->
          <section class="adm-carte" aria-labelledby="f-montants">
            <h2 id="f-montants" class="adm-carte__titre">Montants</h2>
            <ul class="lignes">
              <li v-for="l in lignesPrix" :key="l.nom"><span>{{ l.nom }}</span><span>{{ l.valeur }}</span></li>
              <li class="lignes__total"><span>Total</span><strong>{{ formatPrix(r.total, "XOF") }}</strong></li>
            </ul>
          </section>

          <!-- Paiements -->
          <section class="adm-carte" aria-labelledby="f-paiements">
            <h2 id="f-paiements" class="adm-carte__titre">Paiements</h2>
            <ul v-if="r.historique_paiements?.length" class="paiements">
              <li v-for="p in r.historique_paiements" :key="p.reference" class="paiement">
                <span class="paiement__qui">
                  <strong>{{ p.methode_libelle }}</strong>
                  <span>{{ p.reference }} · {{ dateHeure(p.le) }}<template v-if="p.fournisseur === 'agence'"> · au comptoir</template></span>
                  <span v-if="p.motif" class="paiement__motif">{{ p.motif }}</span>
                </span>
                <span class="paiement__droite">
                  <strong>{{ formatPrix(p.montant, "XOF") }}</strong>
                  <span class="pastille" :class="`pastille--${tonPaiement(p)}`">{{ libellePaiement(p) }}</span>
                </span>
              </li>
            </ul>
            <p v-else class="adm-vide">Aucun paiement pour l'instant.</p>
            <p v-if="r.motif_annulation" class="fiche__motif"><strong>Motif d'annulation :</strong> {{ r.motif_annulation }}</p>
          </section>
        </div>

        <div class="fiche__col">
          <!-- Client -->
          <section class="adm-carte" aria-labelledby="f-client">
            <h2 id="f-client" class="adm-carte__titre">Conducteur</h2>
            <dl class="infos infos--une">
              <div><dt>E-mail</dt><dd><a :href="`mailto:${r.conducteur.email}`" class="adm-lien">{{ r.conducteur.email }}</a></dd></div>
              <div><dt>Téléphone</dt><dd><a :href="`tel:${r.conducteur.telephone}`" class="adm-lien">{{ r.conducteur.telephone }}</a></dd></div>
              <div v-if="r.conducteur.date_naissance"><dt>Né(e) le</dt><dd>{{ dateLongue(r.conducteur.date_naissance) }} · {{ age }} ans</dd></div>
              <div v-if="r.conducteur.permis_numero"><dt>Permis</dt><dd>N° {{ r.conducteur.permis_numero }}</dd><dd v-if="r.conducteur.permis_obtenu_le" class="infos__sec">Obtenu le {{ dateLongue(r.conducteur.permis_obtenu_le) }}</dd></div>
              <div><dt>Compte</dt><dd>{{ r.compte ? r.compte.nom || r.compte.email : "Réservé sans compte" }}</dd></div>
            </dl>
          </section>

          <!-- Véhicule -->
          <section class="adm-carte vehicule" aria-labelledby="f-vehicule">
            <div class="vehicule__photo"><img v-if="r.vehicule?.photo" :src="r.vehicule.photo" alt="" decoding="async" /></div>
            <h2 id="f-vehicule" class="adm-carte__titre">{{ r.vehicule?.nom }}</h2>
            <p class="vehicule__plaque">{{ r.vehicule_admin?.immatriculation }}</p>
            <p class="infos__sec">{{ r.vehicule?.categorie }} · {{ formatNombre(r.vehicule_admin?.kilometrage) }} km au compteur</p>
          </section>

          <!-- Notes -->
          <section class="adm-carte" aria-labelledby="f-notes">
            <h2 id="f-notes" class="adm-carte__titre">Notes</h2>
            <div v-if="r.notes_client" class="note-client">
              <p class="adm-kicker">Message du client</p>
              <p>{{ r.notes_client }}</p>
            </div>
            <label class="form-field">
              <span>Note interne (jamais visible par le client)</span>
              <textarea v-model="notes" rows="4" maxlength="2000" placeholder="Ex. : client fidèle, préfère être appelé le matin."></textarea>
            </label>
            <button type="button" class="adm-btn notes__btn" :disabled="notesEnvoi || notes === (r.notes_internes || '')" @click="enregistrerNotes">
              {{ notesEnvoi ? "Enregistrement…" : "Enregistrer la note" }}
            </button>
          </section>
        </div>
      </div>
    </template>

    <FenetreGeste v-if="geste && r" :reservation="r" :geste="geste" @fermer="geste = null" @fait="apres" />

    <Transition name="adm-toast">
      <p v-if="toast" class="adm-toast" role="status">{{ toast }}</p>
    </Transition>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { admin, etatAdmin } from "../../api/admin";
import FenetreGeste from "../../components/admin/FenetreGeste.vue";
import "../../components/admin/admin.css";
import { dateHeure, dateLongue, formatNombre, formatPrix } from "../../utils/format";

const props = defineProps({ reference: { type: String, required: true } });
const router = useRouter();

const NIVEAUX = ["vide", "1/4", "1/2", "3/4", "plein"];

const r = ref(null);
const erreur = ref("");
const erreurStatut = ref(null);
const geste = ref(null);
const notes = ref("");
const notesEnvoi = ref(false);
const toast = ref("");
let minuterieToast = null;

// Retour à la liste avec les filtres d'avant, si l'on vient de là
const retour = computed(() => {
  const precedent = router.options.history.state.back;
  return typeof precedent === "string" && precedent.startsWith("/admin/reservations?") ? precedent : { name: "AdminReservations" };
});

const etat = computed(() => etatAdmin(r.value));
const edl = computed(() => r.value.etat_des_lieux || {});
const depassement = computed(() => (r.value.km_inclus && edl.value.km_parcourus !== null ? edl.value.km_parcourus - r.value.km_inclus : 0));
const age = computed(() => {
  const n = new Date(r.value.conducteur.date_naissance);
  const a = new Date();
  return a.getFullYear() - n.getFullYear() - (a < new Date(a.getFullYear(), n.getMonth(), n.getDate()) ? 1 : 0);
});

const gestes = computed(() => {
  const a = r.value.actions || {};
  return [
    a.encaisser && { cle: "encaisser", libelle: "Encaisser au comptoir", classe: "adm-btn--plein" },
    a.demarrer && { cle: "demarrer", libelle: "Remettre les clés", classe: "adm-btn--plein" },
    a.terminer && { cle: "terminer", libelle: "Réceptionner le véhicule", classe: "adm-btn--plein" },
    a.annuler && { cle: "annuler", libelle: "Annuler", classe: "adm-btn--danger" },
  ].filter(Boolean);
});

const frise = computed(() => {
  const x = r.value;
  const fait = (date) => (date ? "fait" : "prevu");
  const etapes = [
    { cle: "creee", nom: "Créée", date: x.cree_le, etat: "fait" },
    { cle: "payee", nom: "Payée", date: x.confirmee_le, etat: fait(x.confirmee_le) },
    { cle: "depart", nom: "Départ", date: x.prise_en_charge_le || x.debut, etat: fait(x.prise_en_charge_le) },
    { cle: "retour", nom: "Retour", date: x.restituee_le || x.fin, etat: fait(x.restituee_le) },
  ];
  if (x.statut === "annulee") {
    const coupe = etapes.filter((e) => e.etat === "fait");
    return [...coupe, { cle: "annulee", nom: "Annulée", date: x.annulee_le, etat: "annule" }];
  }
  // L'étape en cours est mise en avant
  const prochaine = etapes.find((e) => e.etat === "prevu");
  if (prochaine) prochaine.etat = "courant";
  return etapes;
});

const lignesPrix = computed(() => {
  const m = r.value.montants;
  const f = (v) => formatPrix(v, "XOF");
  return [
    { nom: `${r.value.nb_jours} jour${r.value.nb_jours > 1 ? "s" : ""} × ${f(m.prix_jour)}`, v: m.sous_total_location, valeur: f(m.sous_total_location) },
    { nom: "Remise durée", v: m.remise_duree, valeur: `−${f(m.remise_duree)}` },
    { nom: "Chauffeur", v: m.total_chauffeur, valeur: f(m.total_chauffeur) },
    { nom: "Protection", v: m.total_assurance, valeur: f(m.total_assurance) },
    { nom: "Options", v: m.total_extras, valeur: f(m.total_extras) },
    { nom: "Livraison", v: m.frais_livraison, valeur: f(m.frais_livraison) },
    { nom: "Retour / récupération", v: m.frais_retour, valeur: f(m.frais_retour) },
    { nom: "Code promo", v: m.remise_promo, valeur: `−${f(m.remise_promo)}` },
  ].filter((l) => l.v);
});

function libellePaiement(p) {
  if (p.statut === "reussi" && p.rembourse) return `Remb. ${formatPrix(p.rembourse, "XOF")}`;
  return { reussi: "Réussi", rembourse: "Remboursé", echoue: "Échoué", en_attente: "En attente", abandonne: "Abandonné" }[p.statut] || p.statut;
}
function tonPaiement(p) {
  if (p.statut === "reussi") return p.rembourse ? "ambre" : "vert";
  if (p.statut === "echoue") return "rouge";
  if (p.statut === "rembourse") return "ambre";
  return "gris";
}

function afficher(message) {
  toast.value = message;
  clearTimeout(minuterieToast);
  minuterieToast = setTimeout(() => (toast.value = ""), 4000);
}

async function charger() {
  erreur.value = "";
  try {
    r.value = await admin.reservation(props.reference);
    notes.value = r.value.notes_internes || "";
  } catch (e) {
    erreurStatut.value = e.statut;
    erreur.value = e.statut === 404 ? "Cette réservation n'existe pas." : e.message || "La réservation n'a pas pu être chargée.";
  }
}

function apres(rep) {
  geste.value = null;
  r.value = rep.data;
  notes.value = rep.data.notes_internes || notes.value;
  afficher(rep.message);
}

async function enregistrerNotes() {
  notesEnvoi.value = true;
  try {
    const rep = await admin.notes(r.value.reference, notes.value.trim() || null);
    r.value = rep.data;
    notes.value = rep.data.notes_internes || "";
    afficher(rep.message);
  } catch (e) {
    afficher(e.champs?.notes_internes?.[0] || e.message || "La note n'a pas été enregistrée.");
  } finally {
    notesEnvoi.value = false;
  }
}

watch(() => props.reference, () => { r.value = null; charger(); }, { immediate: true });
onBeforeUnmount(() => clearTimeout(minuterieToast));
</script>

<style scoped>
.fiche__retour { justify-self: start; }
.fiche__chargement { display: grid; gap: 1rem; }
.fiche__tete { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem 2rem; }
.fiche__ident { display: grid; gap: 0.5rem; min-width: 0; }
.fiche__sous { display: flex; flex-wrap: wrap; align-items: center; gap: 0.4rem 0.8rem; color: var(--muted); font-size: 0.92rem; }
.fiche__actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.fiche__alerte { padding: 0.9rem 1.1rem; border: 1px solid color-mix(in oklch, oklch(0.65 0.19 25) 45%, transparent); border-radius: 14px; background: color-mix(in oklch, oklch(0.65 0.19 25) 10%, transparent); }
.fiche__alerte a { margin-left: 0.4rem; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
.fiche__motif { color: var(--muted); font-size: 0.88rem; }

/* Chronologie */
.frise { display: grid; grid-auto-columns: minmax(0, 1fr); grid-auto-flow: column; padding: 1.1rem 1.2rem; border: 1px solid var(--line); border-radius: 20px; background: var(--surface); }
.frise__etape { position: relative; display: grid; gap: 0.2rem; padding-top: 1.4rem; }
.frise__etape::before { position: absolute; top: 5px; right: 0; left: 0; height: 2px; background: var(--line-strong); content: ""; }
.frise__etape:last-child::before { right: auto; width: 12px; }
.frise__etape.is-fait::before { background: var(--accent); }
.frise__point { position: absolute; top: 0; left: 0; width: 12px; height: 12px; border: 2px solid var(--line-strong); border-radius: 50%; background: var(--surface); }
.is-fait .frise__point { border-color: var(--accent); background: var(--accent); }
.is-courant .frise__point { border-color: var(--accent); box-shadow: 0 0 0 4px color-mix(in oklch, var(--accent) 25%, transparent); }
.is-annule .frise__point { border-color: oklch(0.65 0.19 25); background: oklch(0.65 0.19 25); }
.frise__nom { font-size: 0.85rem; font-weight: 800; }
.is-prevu .frise__nom, .is-courant .frise__nom { color: var(--muted); }
.frise__date { color: var(--muted); font-size: 0.78rem; }

.fiche__grille { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); align-items: start; gap: 1rem; }
.fiche__col { display: grid; gap: 1rem; min-width: 0; }

.infos { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.9rem 1.2rem; }
.infos--une { grid-template-columns: minmax(0, 1fr); }
.infos__large { grid-column: 1 / -1; }
.infos dt { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.infos dd { margin-top: 0.2rem; overflow-wrap: anywhere; }
.infos__sec { color: var(--muted); font-size: 0.85rem; }

.edl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.edl__col { display: grid; gap: 0.3rem; }
.edl__rem { color: var(--muted); font-size: 0.88rem; white-space: pre-line; }
.edl__bilan { padding: 0.6rem 0.8rem; border-radius: 10px; background: var(--surface-2); font-size: 0.9rem; font-weight: 700; }
.edl__bilan.is-depasse { background: color-mix(in oklch, var(--accent) 18%, transparent); color: var(--accent-text); }

.lignes { display: grid; gap: 0.45rem; font-size: 0.92rem; }
.lignes li { display: flex; justify-content: space-between; gap: 1rem; }
.lignes li span:last-child { font-variant-numeric: tabular-nums; }
.lignes__total { margin-top: 0.3rem; padding-top: 0.6rem; border-top: 1px solid var(--line); font-size: 1.05rem; }
.lignes__total strong { font-family: var(--font-display); }

.paiements { display: grid; }
.paiement { display: flex; justify-content: space-between; gap: 1rem; padding: 0.7rem 0; }
.paiement + .paiement { border-top: 1px solid var(--line); }
.paiement__qui { display: grid; gap: 0.1rem; min-width: 0; font-size: 0.9rem; }
.paiement__qui > span { color: var(--muted); font-size: 0.8rem; }
.paiement__motif { font-style: italic; }
.paiement__droite { display: grid; flex: none; justify-items: end; gap: 0.25rem; font-variant-numeric: tabular-nums; }

.vehicule__photo { aspect-ratio: 16 / 9; overflow: hidden; border-radius: 14px; background: var(--surface-2); }
.vehicule__photo img { width: 100%; height: 100%; object-fit: cover; }
.vehicule__plaque { justify-self: start; padding: 0.25rem 0.7rem; border: 1px solid var(--line-strong); border-radius: 6px; font-family: var(--font-display); font-size: 0.9rem; letter-spacing: 0.08em; }

.note-client { display: grid; gap: 0.3rem; padding: 0.8rem 0.9rem; border-left: 3px solid var(--accent); border-radius: 4px 12px 12px 4px; background: var(--surface-2); font-size: 0.92rem; }
.notes__btn { justify-self: start; }

@media (max-width: 1023px) {
  .fiche__grille { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 640px) {
  .fiche__actions { display: grid; width: 100%; grid-template-columns: minmax(0, 1fr); }
  .frise { grid-auto-flow: row; gap: 0.2rem; padding: 1rem; }
  .frise__etape { grid-template-columns: 7rem 1fr; padding: 0 0 0 1.6rem; }
  .frise__etape::before { top: 14px; bottom: -6px; left: 5px; width: 2px; height: auto; }
  .frise__etape:last-child::before { display: none; }
  .frise__point { top: 3px; }
  .infos, .edl { grid-template-columns: minmax(0, 1fr); }
}
</style>
