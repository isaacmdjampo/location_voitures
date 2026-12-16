<template>
  <section class="tunnel" data-motion="manual">
    <div v-if="erreurChargement" class="tunnel__etat">
      <p class="eyebrow">Oups</p>
      <h1>{{ erreurChargement }}</h1>
      <router-link :to="{ name: 'PageVehicules' }" class="btn btn-primary">Voir la flotte</router-link>
    </div>

    <template v-else>
      <header class="tunnel__head">
        <router-link :to="{ name: 'DetailVehicule', params: { id: slug } }" class="tunnel__retour">← {{ vehicule?.nom || "Retour au véhicule" }}</router-link>
        <div class="tunnel__titre">
          <h1>{{ mode === "location" ? "Louer aujourd'hui" : "Réserver" }}<span v-if="vehicule" class="font-serif-accent"> {{ vehicule.nom }}</span></h1>
          <div class="mode-switch" role="group" aria-label="Type de location">
            <button type="button" :aria-pressed="mode === 'reservation'" @click="changerMode('reservation')">Réserver une date</button>
            <button type="button" :aria-pressed="mode === 'location'" @click="changerMode('location')">Partir aujourd'hui</button>
          </div>
        </div>
        <ol class="etapes" aria-label="Étapes de la réservation">
          <li v-for="(nom, i) in ETAPES" :key="nom" :class="{ 'is-done': i < etape, 'is-current': i === etape }">
            <button type="button" :disabled="i > etapeMax" :aria-current="i === etape ? 'step' : undefined" @click="allerA(i)">
              <span class="etapes__num">{{ i < etape ? "✓" : i + 1 }}</span><span class="etapes__nom">{{ nom }}</span>
            </button>
          </li>
        </ol>
      </header>

      <div class="tunnel__grid">
        <div class="tunnel__main">
          <p v-if="erreurGlobale" class="form-alert form-alert--error" role="alert">{{ erreurGlobale }}</p>

          <Transition :name="sens" mode="out-in">
            <!-- 1. Dates et lieu -->
            <section v-if="etape === 0" key="0" class="panneau" aria-labelledby="t-dates">
              <h2 id="t-dates">Quand et où ?</h2>

              <div v-if="mode === 'location' && !heuresDepart.length" class="form-alert form-alert--error">
                Plus aucun départ possible aujourd'hui.
                <button type="button" class="form-link" @click="changerMode('reservation')">Réserver pour demain</button>
              </div>

              <div class="form-row form-row--2">
                <label class="form-field" :class="{ 'has-error': err('debut') }">
                  <span>Départ</span>
                  <input v-if="mode === 'reservation'" v-model="form.debutDate" type="date" :min="demain" required />
                  <input v-else type="text" value="Aujourd'hui" readonly aria-readonly="true" />
                </label>
                <label class="form-field" :class="{ 'has-error': err('debut') }">
                  <span>Heure de départ</span>
                  <select v-model="form.debutHeure">
                    <option v-for="h in heuresDepart" :key="h" :value="h">{{ h }}</option>
                  </select>
                </label>
              </div>
              <p v-if="err('debut')" class="form-field__error" role="alert">{{ err("debut") }}</p>

              <div class="form-row form-row--2">
                <label class="form-field" :class="{ 'has-error': err('fin') }">
                  <span>Retour</span>
                  <input v-model="form.finDate" type="date" :min="form.debutDate" required />
                </label>
                <label class="form-field" :class="{ 'has-error': err('fin') }">
                  <span>Heure de retour</span>
                  <select v-model="form.finHeure">
                    <option v-for="h in HEURES" :key="h" :value="h">{{ h }}</option>
                  </select>
                </label>
              </div>
              <p v-if="err('fin')" class="form-field__error" role="alert">{{ err("fin") }}</p>
              <p v-if="err('vehicule')" class="form-alert form-alert--error" role="alert">
                {{ err("vehicule") }}
                <router-link :to="{ name: 'PageVehicules', query: { debut: payload.debut, fin: payload.fin } }" class="form-link">Voir les voitures libres</router-link>
              </p>

              <div v-if="vehicule?.agence" class="lieu">
                <p class="lieu__titre">Retrait du véhicule</p>
                <div class="choix" role="radiogroup" aria-label="Retrait du véhicule">
                  <label class="choix__carte" :class="{ 'is-on': !form.livraison }">
                    <input v-model="form.livraison" type="radio" :value="false" />
                    <strong>En agence</strong>
                    <span>{{ vehicule.agence.nom }}<br />{{ vehicule.agence.adresse }}</span>
                    <em>Inclus</em>
                  </label>
                  <label class="choix__carte" :class="{ 'is-on': form.livraison, 'is-off': !vehicule.agence.livraison_possible }">
                    <input v-model="form.livraison" type="radio" :value="true" :disabled="!vehicule.agence.livraison_possible" />
                    <strong>Livraison à votre adresse</strong>
                    <span>{{ vehicule.agence.livraison_possible ? "Partout à Abidjan, au moins 2 h après la commande." : "Non proposée depuis ce point relais." }}</span>
                    <em>+ {{ formatPrix(config?.frais_livraison ?? 0) }}</em>
                  </label>
                </div>
                <label v-if="form.livraison" class="form-field" :class="{ 'has-error': err('adresse_livraison') }">
                  <span>Adresse de livraison</span>
                  <input v-model.trim="form.adresse_livraison" type="text" autocomplete="street-address" placeholder="Ex. Cocody Angré, 8e tranche, villa 12" />
                  <span v-if="err('adresse_livraison')" class="form-field__error" role="alert">{{ err("adresse_livraison") }}</span>
                </label>
                <p v-if="err('livraison')" class="form-field__error" role="alert">{{ err("livraison") }}</p>

                <p class="lieu__titre">Retour du véhicule</p>
                <div class="choix" role="radiogroup" aria-label="Retour du véhicule">
                  <label class="choix__carte" :class="{ 'is-on': !form.recuperation }">
                    <input v-model="form.recuperation" type="radio" :value="false" />
                    <strong>Dans une agence</strong>
                    <span>Celle de départ ou une autre du réseau.</span>
                    <em>{{ fraisRetourAgence ? `+ ${formatPrix(fraisRetourAgence)}` : "Inclus" }}</em>
                  </label>
                  <label class="choix__carte" :class="{ 'is-on': form.recuperation }">
                    <input v-model="form.recuperation" type="radio" :value="true" />
                    <strong>On vient la chercher</strong>
                    <span>Nous récupérons la voiture à l'adresse de votre choix.</span>
                    <em>+ {{ formatPrix(config?.frais_recuperation ?? 0) }}</em>
                  </label>
                </div>
                <label v-if="!form.recuperation" class="form-field" :class="{ 'has-error': err('agence_retour_id') }">
                  <span>Agence de retour</span>
                  <select v-model="form.agence_retour_id">
                    <option v-for="a in agences" :key="a.id" :value="a.id">
                      {{ a.nom }}{{ a.ouverte_24h ? " · 24 h/24" : "" }}{{ a.id !== vehicule.agence.id && a.frais_retour_autre_agence ? ` (+ ${formatPrix(a.frais_retour_autre_agence)})` : "" }}
                    </option>
                  </select>
                  <span v-if="err('agence_retour_id')" class="form-field__error" role="alert">{{ err("agence_retour_id") }}</span>
                </label>
                <label v-else class="form-field" :class="{ 'has-error': err('adresse_recuperation') }">
                  <span>Adresse de récupération</span>
                  <input v-model.trim="form.adresse_recuperation" type="text" autocomplete="street-address" placeholder="Ex. Hôtel Ivoire, Cocody" />
                  <span v-if="err('adresse_recuperation')" class="form-field__error" role="alert">{{ err("adresse_recuperation") }}</span>
                </label>
              </div>
            </section>

            <!-- 2. Options -->
            <section v-else-if="etape === 1" key="1" class="panneau" aria-labelledby="t-options">
              <h2 id="t-options">Votre protection</h2>
              <div class="protections" role="radiogroup" aria-label="Formule de protection">
                <label v-for="a in assurances" :key="a.code" class="protection" :class="{ 'is-on': form.assurance === a.code }">
                  <input v-model="form.assurance" type="radio" :value="a.code" />
                  <span v-if="a.recommandee" class="protection__badge">Recommandée</span>
                  <strong>{{ a.nom }}</strong>
                  <span class="protection__prix">{{ a.prix_jour ? `+ ${formatPrix(a.prix_jour)} / jour` : "Incluse" }}</span>
                  <span class="protection__franchise">Franchise : {{ a.franchise ? formatPrix(a.franchise) : "aucune" }}</span>
                  <ul><li v-for="c in a.couvertures" :key="c">{{ c }}</li></ul>
                </label>
              </div>

              <template v-if="vehicule?.chauffeur_disponible">
                <h2>Avec chauffeur ?</h2>
                <label class="interrupteur" :class="{ 'is-on': form.avec_chauffeur }">
                  <input v-model="form.avec_chauffeur" type="checkbox" role="switch" />
                  <span class="interrupteur__piste" aria-hidden="true"><span></span></span>
                  <span>
                    <strong>Un chauffeur professionnel conduit pour vous</strong>
                    <small>+ {{ formatPrix(vehicule.prix_chauffeur_jour) }} / jour · il connaît Abidjan par cœur, vous n'avez pas besoin de permis.</small>
                  </span>
                </label>
                <p v-if="err('avec_chauffeur')" class="form-field__error" role="alert">{{ err("avec_chauffeur") }}</p>
              </template>

              <h2>Options</h2>
              <ul class="extras">
                <li v-for="x in extras" :key="x.code" class="extra" :class="{ 'is-on': form.extras[x.code] > 0 }">
                  <div>
                    <strong>{{ x.nom }}</strong>
                    <span>{{ x.description }}</span>
                    <em>{{ formatPrix(x.prix) }}{{ x.type_tarif === "par_jour" ? " / jour" : " forfait" }}<template v-if="x.plafond"> · max. {{ formatPrix(x.plafond) }}</template></em>
                  </div>
                  <div class="stepper" role="group" :aria-label="`Quantité : ${x.nom}`">
                    <button type="button" :disabled="!form.extras[x.code]" :aria-label="`Retirer ${x.nom}`" @click="quantite(x, -1)">−</button>
                    <output aria-live="polite">{{ form.extras[x.code] || 0 }}</output>
                    <button type="button" :disabled="(form.extras[x.code] || 0) >= x.quantite_max" :aria-label="`Ajouter ${x.nom}`" @click="quantite(x, 1)">+</button>
                  </div>
                </li>
              </ul>
              <p v-if="err('extras')" class="form-field__error" role="alert">{{ err("extras") }}</p>

              <h2>Code promo</h2>
              <form class="promo" @submit.prevent="appliquerPromo">
                <label class="form-field" :class="{ 'has-error': err('code_promo') }">
                  <span class="sr-only">Code promo</span>
                  <input v-model.trim="form.code_promo" type="text" autocomplete="off" autocapitalize="characters" placeholder="Ex. BIENVENUE10" />
                </label>
                <button v-if="!promoApplique" type="submit" class="btn btn-ghost" :disabled="!form.code_promo">Appliquer</button>
                <button v-else type="button" class="btn btn-ghost" @click="retirerPromo">Retirer</button>
              </form>
              <p v-if="err('code_promo')" class="form-field__error" role="alert">{{ err("code_promo") }}</p>
              <p v-else-if="devis?.code_promo" class="promo__ok" role="status">✓ {{ devis.code_promo.description || "Code appliqué" }}</p>
            </section>

            <!-- 3. Conducteur -->
            <section v-else-if="etape === 2" key="2" class="panneau" aria-labelledby="t-conducteur">
              <h2 id="t-conducteur">{{ form.avec_chauffeur ? "Vos coordonnées" : "Le conducteur principal" }}</h2>
              <p v-if="auth.connecte" class="info">Connecté en tant que <strong>{{ auth.user.nom_complet }}</strong> : vos informations sont pré-remplies.</p>
              <p v-else class="info">
                Pas besoin de compte pour réserver.
                <router-link :to="{ name: 'Connexion', query: { redirect: route.fullPath } }" class="form-link">Déjà client ? Connectez-vous</router-link> pour aller plus vite.
              </p>

              <div class="form-row form-row--2">
                <label class="form-field" :class="{ 'has-error': err('client_prenom') }">
                  <span>Prénom</span>
                  <input v-model.trim="form.client_prenom" type="text" autocomplete="given-name" required />
                  <span v-if="err('client_prenom')" class="form-field__error" role="alert">{{ err("client_prenom") }}</span>
                </label>
                <label class="form-field" :class="{ 'has-error': err('client_nom') }">
                  <span>Nom</span>
                  <input v-model.trim="form.client_nom" type="text" autocomplete="family-name" required />
                  <span v-if="err('client_nom')" class="form-field__error" role="alert">{{ err("client_nom") }}</span>
                </label>
              </div>
              <div class="form-row form-row--2">
                <label class="form-field" :class="{ 'has-error': err('client_email') }">
                  <span>E-mail</span>
                  <input v-model.trim="form.client_email" type="email" autocomplete="email" inputmode="email" required />
                  <span v-if="err('client_email')" class="form-field__error" role="alert">{{ err("client_email") }}</span>
                  <span v-else class="form-field__hint">Le récapitulatif et le lien de suivi y seront envoyés.</span>
                </label>
                <label class="form-field" :class="{ 'has-error': err('client_telephone') }">
                  <span>Téléphone (WhatsApp de préférence)</span>
                  <input v-model.trim="form.client_telephone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+225 07 00 00 00 00" required />
                  <span v-if="err('client_telephone')" class="form-field__error" role="alert">{{ err("client_telephone") }}</span>
                </label>
              </div>

              <template v-if="!form.avec_chauffeur">
                <div class="form-row form-row--2">
                  <label class="form-field" :class="{ 'has-error': err('client_date_naissance') }">
                    <span>Date de naissance</span>
                    <input v-model="form.client_date_naissance" type="date" autocomplete="bday" :max="aujourdhui()" required />
                    <span v-if="err('client_date_naissance')" class="form-field__error" role="alert">{{ err("client_date_naissance") }}</span>
                    <span v-else class="form-field__hint">Âge minimum pour ce véhicule : {{ ageMinimum }} ans.</span>
                  </label>
                  <label class="form-field" :class="{ 'has-error': err('permis_obtenu_le') }">
                    <span>Permis obtenu le (facultatif)</span>
                    <input v-model="form.permis_obtenu_le" type="date" :max="aujourdhui()" />
                    <span v-if="err('permis_obtenu_le')" class="form-field__error" role="alert">{{ err("permis_obtenu_le") }}</span>
                    <span v-else class="form-field__hint">{{ vehicule?.permis_annees_min ?? 2 }} ans de permis minimum. Le permis sera vérifié en agence.</span>
                  </label>
                </div>
                <label class="form-field">
                  <span>Numéro de permis (facultatif)</span>
                  <input v-model.trim="form.permis_numero" type="text" autocomplete="off" />
                </label>
              </template>

              <label class="form-field">
                <span>Un message pour l'agence ? (facultatif)</span>
                <textarea v-model="form.notes_client" maxlength="1000" placeholder="Numéro de vol, siège bébé déjà installé, heure d'arrivée…"></textarea>
              </label>
            </section>

            <!-- 4. Confirmation -->
            <section v-else key="3" class="panneau" aria-labelledby="t-confirmer">
              <h2 id="t-confirmer">Vérifiez et confirmez</h2>
              <dl class="verif">
                <div><dt>Dates</dt><dd>{{ dateHeure(devis?.debut) }} → {{ dateHeure(devis?.fin) }}</dd><button type="button" class="form-link" @click="allerA(0)">Modifier</button></div>
                <div><dt>Retrait</dt><dd>{{ form.livraison ? `Livraison : ${form.adresse_livraison}` : devis?.agence_depart?.nom }}</dd><button type="button" class="form-link" @click="allerA(0)">Modifier</button></div>
                <div><dt>Retour</dt><dd>{{ form.recuperation ? `Récupération : ${form.adresse_recuperation}` : devis?.agence_retour?.nom }}</dd><button type="button" class="form-link" @click="allerA(0)">Modifier</button></div>
                <div><dt>Protection</dt><dd>{{ devis?.assurance?.nom }}{{ form.avec_chauffeur ? " · avec chauffeur" : "" }}</dd><button type="button" class="form-link" @click="allerA(1)">Modifier</button></div>
                <div><dt>Options</dt><dd>{{ devis?.extras?.length ? devis.extras.map((e) => (e.quantite > 1 ? `${e.nom} × ${e.quantite}` : e.nom)).join(", ") : "Aucune" }}</dd><button type="button" class="form-link" @click="allerA(1)">Modifier</button></div>
                <div><dt>Conducteur</dt><dd>{{ form.client_prenom }} {{ form.client_nom }} · {{ form.client_telephone }}</dd><button type="button" class="form-link" @click="allerA(2)">Modifier</button></div>
              </dl>

              <div class="etapes-suivantes">
                <p><strong>Et ensuite ?</strong></p>
                <ol>
                  <li>La voiture vous est réservée pendant {{ config?.paiement_delai_minutes ?? 30 }} minutes.</li>
                  <li>Vous réglez en ligne (Orange Money, MTN, Moov, Wave ou carte).</li>
                  <li>Vous recevez la confirmation par e-mail et WhatsApp.</li>
                </ol>
              </div>

              <label class="form-check" :class="{ 'has-error': err('accepte_conditions') }">
                <input v-model="form.accepte_conditions" type="checkbox" />
                <span>J'accepte les <router-link to="/conditions" target="_blank" class="form-link">conditions de location</router-link> et la politique d'annulation.</span>
              </label>
              <p v-if="err('accepte_conditions')" class="form-field__error" role="alert">{{ err("accepte_conditions") }}</p>
            </section>
          </Transition>

          <div class="tunnel__nav">
            <button v-if="etape > 0" type="button" class="btn btn-ghost" @click="allerA(etape - 1)">← Retour</button>
            <button type="button" class="btn btn-primary tunnel__suivant" :disabled="envoi || (etape === 0 && mode === 'location' && !heuresDepart.length)" @click="continuer">
              {{ envoi ? "Enregistrement…" : etape === 3 ? `Confirmer · ${devis ? formatPrix(devis.total) : ""}` : "Continuer" }}
              <span v-if="!envoi" class="btn-arrow" aria-hidden="true">→</span>
            </button>
          </div>
        </div>

        <aside class="tunnel__recap" aria-label="Récapitulatif du prix">
          <RecapDevis :vehicule="vehicule" :devis="devis" :chargement="calcul" :mode="mode" :config="config" @prolonger="prolonger" />
        </aside>
      </div>

      <!-- Barre mobile : total toujours visible -->
      <div class="barre-mobile">
        <button v-if="etape > 0" type="button" class="barre-mobile__retour" aria-label="Étape précédente" @click="allerA(etape - 1)">←</button>
        <div class="barre-mobile__total">
          <span>Total</span>
          <strong>{{ devis ? formatPrix(devis.total) : "…" }}</strong>
        </div>
        <button type="button" class="btn btn-primary" :disabled="envoi" @click="continuer">{{ etape === 3 ? "Confirmer" : "Continuer" }}</button>
      </div>
    </template>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import RecapDevis from "../../components/reservation/RecapDevis.vue";
import { catalogue, referentiel } from "../../api/catalogue";
import { memoriserReservation, reservations } from "../../api/reservations";
import { useAuthStore } from "../../stores/auth";
import { ajouterJours, aujourdhui, dateHeure, formatPrix, minutesMaintenant, versHeure } from "../../utils/format";

const ETAPES = ["Dates et lieu", "Options", "Conducteur", "Confirmation"];
const HEURES = Array.from({ length: 48 }, (_, i) => versHeure(i * 30));
// Champs renvoyés par l'API → étape où les corriger.
const CHAMPS_ETAPE = {
  debut: 0, fin: 0, vehicule: 0, agence_retour_id: 0, livraison: 0, adresse_livraison: 0, recuperation: 0, adresse_recuperation: 0,
  avec_chauffeur: 1, assurance: 1, extras: 1, code_promo: 1,
  client_prenom: 2, client_nom: 2, client_email: 2, client_telephone: 2, client_date_naissance: 2, permis_numero: 2, permis_obtenu_le: 2, notes_client: 2,
  accepte_conditions: 3,
};

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const slug = String(route.params.id);
const mode = computed(() => (route.name === "Louer" ? "location" : "reservation"));
const cleBrouillon = `locavia-tunnel-${slug}`;

const vehicule = ref(null);
const erreurChargement = ref("");
const agences = ref([]);
const assurances = ref([]);
const extras = ref([]);
const config = ref(null);

const etape = ref(0);
const etapeMax = ref(0);
const sens = ref("etape-avant");
const devis = ref(null);
const calcul = ref(false);
const envoi = ref(false);
const erreursLocales = reactive({});
const erreursServeur = ref({});
const erreurGlobale = ref("");
const promoApplique = ref("");

const demain = ajouterJours(aujourdhui(), 1);

const form = reactive({
  debutDate: "", debutHeure: "10:00", finDate: "", finHeure: "10:00",
  agence_retour_id: null, livraison: false, adresse_livraison: "", recuperation: false, adresse_recuperation: "",
  assurance: "", avec_chauffeur: false, extras: {}, code_promo: "",
  client_prenom: "", client_nom: "", client_email: "", client_telephone: "",
  client_date_naissance: "", permis_numero: "", permis_obtenu_le: "", notes_client: "",
  accepte_conditions: false,
});

// --- Heures proposées ---------------------------------------------------------------------
/** Louer aujourd'hui : départ au plus tôt dans 1 h (2 h avec livraison), par créneaux de 30 min. */
const heuresDepart = computed(() => {
  if (mode.value === "reservation") return HEURES;
  const delai = form.livraison ? config.value?.livraison_delai_min_minutes ?? 120 : config.value?.location_delai_min_minutes ?? 60;
  const premier = Math.ceil((minutesMaintenant() + delai) / 30) * 30;
  return HEURES.filter((h) => { const [hh, mm] = h.split(":").map(Number); return hh * 60 + mm >= premier; });
});

function datesParDefaut() {
  if (mode.value === "location") {
    form.debutDate = aujourdhui();
    form.debutHeure = heuresDepart.value[0] || "23:30";
    form.finDate = ajouterJours(form.debutDate, 1);
    form.finHeure = form.debutHeure;
  } else {
    form.debutDate = demain;
    form.debutHeure = "10:00";
    form.finDate = ajouterJours(demain, 3);
    form.finHeure = "10:00";
  }
}

function lireRequete() {
  const [dDate, dHeure] = String(route.query.debut || "").split("T");
  const [fDate, fHeure] = String(route.query.fin || "").split("T");
  if (!dDate || !fDate) return false;
  form.debutDate = dDate;
  form.debutHeure = (dHeure || "10:00").slice(0, 5);
  form.finDate = fDate;
  form.finHeure = (fHeure || "10:00").slice(0, 5);
  return true;
}

watch(heuresDepart, (liste) => {
  if (mode.value === "location" && liste.length && !liste.includes(form.debutHeure)) form.debutHeure = liste[0];
});
watch(() => form.debutDate, (d) => { if (form.finDate && form.finDate < d) form.finDate = ajouterJours(d, 1); });

// --- Devis en direct ----------------------------------------------------------------------
const payload = computed(() => ({
  vehicule: slug,
  mode: mode.value,
  debut: `${form.debutDate}T${form.debutHeure}`,
  fin: `${form.finDate}T${form.finHeure}`,
  agence_retour_id: form.recuperation ? null : form.agence_retour_id,
  livraison: form.livraison,
  // Le devis a seulement besoin de savoir qu'il y a une adresse ; elle est exigée à l'étape suivante.
  adresse_livraison: form.livraison ? form.adresse_livraison || "à préciser" : null,
  recuperation: form.recuperation,
  adresse_recuperation: form.recuperation ? form.adresse_recuperation || "à préciser" : null,
  avec_chauffeur: form.avec_chauffeur,
  assurance: form.assurance || null,
  extras: Object.entries(form.extras).filter(([, q]) => q > 0).map(([code, q]) => ({ code, quantite: q })),
  code_promo: promoApplique.value || null,
}));

let minuteur = 0;
let controleur = null;
watch(() => JSON.stringify(payload.value), () => {
  if (!vehicule.value || !form.debutDate || !form.finDate) return;
  clearTimeout(minuteur);
  calcul.value = true;
  minuteur = setTimeout(calculer, 300);
});

async function calculer() {
  controleur?.abort();
  controleur = new AbortController();
  try {
    devis.value = await reservations.devis(payload.value, { signal: controleur.signal });
    erreursServeur.value = {};
    if (!envoi.value) erreurGlobale.value = "";
    if (!form.assurance && devis.value.assurance) form.assurance = devis.value.assurance.code;
  } catch (e) {
    if (e?.code === "ERR_CANCELED" || e?.name === "CanceledError") return;
    if (Object.keys(e.champs || {}).length) {
      erreursServeur.value = Object.fromEntries(Object.entries(e.champs).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v]));
    } else {
      erreurGlobale.value = e.message || "Le prix n'a pas pu être calculé. Réessayez dans un instant.";
    }
  } finally {
    if (!controleur?.signal.aborted) calcul.value = false;
  }
}

// Une erreur disparaît dès que l'on corrige le champ concerné.
watch(() => ({ ...form }), (nouveau, ancien) => {
  for (const champ of Object.keys(nouveau)) {
    if (nouveau[champ] === ancien[champ]) continue;
    delete erreursLocales[champ];
    if (erreursServeur.value[champ]) {
      const { [champ]: _retire, ...reste } = erreursServeur.value;
      erreursServeur.value = reste;
    }
  }
});

/** Erreur d'un champ : saisie locale, puis réponse de l'API, puis devis. */
function err(champ) {
  return erreursLocales[champ] || erreursServeur.value[champ] || devis.value?.erreurs?.[champ] || "";
}

const erreursDeLEtape = (i) => Object.keys(CHAMPS_ETAPE).filter((c) => CHAMPS_ETAPE[c] === i && err(c));

// --- Actions ------------------------------------------------------------------------------
function quantite(extra, delta) {
  const q = Math.max(0, Math.min(extra.quantite_max, (form.extras[extra.code] || 0) + delta));
  form.extras = { ...form.extras, [extra.code]: q };
}

function appliquerPromo() {
  delete erreursLocales.code_promo;
  promoApplique.value = form.code_promo.toUpperCase();
}

function retirerPromo() {
  promoApplique.value = "";
  form.code_promo = "";
}

function prolonger(jours) {
  form.finDate = ajouterJours(form.finDate, jours);
}

function changerMode(nouveau) {
  if (nouveau === mode.value) return;
  router.replace({ name: nouveau === "location" ? "Louer" : "Reservation", params: { id: slug } });
}

watch(mode, () => { datesParDefaut(); etape.value = 0; });

function allerA(i) {
  if (i > etapeMax.value) return;
  sens.value = i < etape.value ? "etape-arriere" : "etape-avant";
  etape.value = i;
  erreurGlobale.value = "";
  haut();
}

function haut() {
  const el = document.querySelector(".tunnel__head");
  if (el && el.getBoundingClientRect().top < 0) el.scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
}

function validerLocalement(i) {
  Object.keys(erreursLocales).forEach((k) => delete erreursLocales[k]);
  if (i === 0) {
    if (form.livraison && !form.adresse_livraison) erreursLocales.adresse_livraison = "Indiquez l'adresse où vous livrer le véhicule.";
    if (form.recuperation && !form.adresse_recuperation) erreursLocales.adresse_recuperation = "Indiquez l'adresse où récupérer le véhicule.";
  }
  if (i === 1 && form.code_promo && form.code_promo.toUpperCase() !== promoApplique.value) {
    erreursLocales.code_promo = "Cliquez sur « Appliquer » pour utiliser ce code, ou videz le champ.";
  }
  if (i === 2) {
    if (!form.client_prenom) erreursLocales.client_prenom = "Indiquez le prénom.";
    if (!form.client_nom) erreursLocales.client_nom = "Indiquez le nom.";
    if (!/^\S+@\S+\.\S+$/.test(form.client_email)) erreursLocales.client_email = "Indiquez une adresse e-mail valide.";
    if (!/^\+?[0-9 ().-]{8,}$/.test(form.client_telephone)) erreursLocales.client_telephone = "Indiquez un numéro valide (ex. +225 07 00 00 00 00).";
    if (!form.avec_chauffeur && !form.client_date_naissance) erreursLocales.client_date_naissance = "Indiquez la date de naissance du conducteur.";
  }
  if (i === 3 && !form.accepte_conditions) erreursLocales.accepte_conditions = "Cochez la case pour accepter les conditions de location.";
  return Object.keys(erreursLocales).length === 0;
}

async function continuer() {
  erreurGlobale.value = "";
  if (calcul.value) await new Promise((r) => { const stop = watch(calcul, (v) => { if (!v) { stop(); r(); } }); });
  if (!validerLocalement(etape.value)) return;
  // Les erreurs du devis bloquent seulement l'étape où on peut les corriger (la date de naissance se vérifie à l'envoi).
  if (etape.value < 2 && erreursDeLEtape(etape.value).length) return;
  if (etape.value < 3) {
    etapeMax.value = Math.max(etapeMax.value, etape.value + 1);
    allerA(etape.value + 1);
    return;
  }
  await envoyer();
}

async function envoyer() {
  envoi.value = true;
  try {
    const { extras: _e, code_promo: _c, ...base } = payload.value;
    const r = await reservations.creer({
      ...base,
      adresse_livraison: form.livraison ? form.adresse_livraison : null,
      adresse_recuperation: form.recuperation ? form.adresse_recuperation : null,
      extras: payload.value.extras,
      code_promo: promoApplique.value || null,
      client_prenom: form.client_prenom,
      client_nom: form.client_nom,
      client_email: form.client_email,
      client_telephone: form.client_telephone,
      client_date_naissance: form.avec_chauffeur ? form.client_date_naissance || null : form.client_date_naissance,
      permis_numero: form.permis_numero || null,
      permis_obtenu_le: form.permis_obtenu_le || null,
      notes_client: form.notes_client || null,
      accepte_conditions: form.accepte_conditions,
    });
    const reference = r.data.reference;
    memoriserReservation({ reference, token: r.acces.token, vehicule: vehicule.value?.nom, debut: r.data.debut });
    sessionStorage.removeItem(cleBrouillon);
    router.push({ name: "MaReservation", params: { reference }, query: { t: r.acces.token, nouveau: "1" } });
  } catch (e) {
    if (Object.keys(e.champs || {}).length) {
      erreursServeur.value = Object.fromEntries(Object.entries(e.champs).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v]));
      const premiere = Math.min(...Object.keys(erreursServeur.value).map((c) => CHAMPS_ETAPE[c] ?? 3));
      if (premiere < etape.value) allerA(premiere);
      erreurGlobale.value = "Certaines informations sont à corriger.";
    } else {
      erreurGlobale.value = e.message || "La réservation n'a pas pu être enregistrée. Réessayez.";
    }
  } finally {
    envoi.value = false;
  }
}

// --- Brouillon (rechargement de page) et pré-remplissage ------------------------------------
watch(form, () => {
  try { sessionStorage.setItem(cleBrouillon, JSON.stringify({ mode: mode.value, form, promo: promoApplique.value, etape: etape.value, etapeMax: etapeMax.value })); } catch { /* ignore */ }
}, { deep: true });

function restaurerBrouillon() {
  try {
    const b = JSON.parse(sessionStorage.getItem(cleBrouillon) || "null");
    if (!b) return false;
    if (b.mode !== mode.value) {
      // Passage Réserver ↔ Louer : on garde options et coordonnées, les dates repartent des valeurs par défaut.
      const { debutDate: _d, debutHeure: _h, finDate: _f, finHeure: _g, ...reste } = b.form;
      Object.assign(form, reste, { accepte_conditions: false });
      promoApplique.value = b.promo || "";
      return false;
    }
    Object.assign(form, b.form, { accepte_conditions: false });
    promoApplique.value = b.promo || "";
    etapeMax.value = Math.min(b.etapeMax || 0, 2);
    etape.value = Math.min(b.etape || 0, etapeMax.value);
    return true;
  } catch {
    return false;
  }
}

function preremplir(u) {
  if (!u) return;
  form.client_prenom ||= u.prenom || "";
  form.client_nom ||= u.nom || "";
  form.client_email ||= u.email || "";
  form.client_telephone ||= u.telephone || "";
  form.client_date_naissance ||= u.date_naissance || "";
  form.permis_numero ||= u.permis_numero || "";
  form.permis_obtenu_le ||= u.permis_obtenu_le || "";
}
watch(() => auth.user, preremplir, { immediate: true });

const fraisRetourAgence = computed(() => {
  const a = agences.value.find((x) => x.id === form.agence_retour_id);
  return a && a.id !== vehicule.value?.agence?.id ? a.frais_retour_autre_agence : 0;
});
const ageMinimum = computed(() => Math.max(vehicule.value?.age_minimum ?? 21, config.value?.age_minimum_conducteur ?? 21));

async function charger() {
  if (!restaurerBrouillon() && !lireRequete()) datesParDefaut();
  if (mode.value === "location") form.debutDate = aujourdhui();
  try {
    const [fiche, ag, as, ex, cf] = await Promise.all([
      catalogue.fiche(slug), referentiel.agences(), referentiel.assurances(), referentiel.extras(), referentiel.config(),
    ]);
    agences.value = ag;
    assurances.value = as;
    extras.value = ex;
    config.value = cf;
    vehicule.value = fiche.data;
    if (!vehicule.value.disponible) {
      erreurChargement.value = `${vehicule.value.nom} n'est pas disponible à la location pour le moment.`;
      return;
    }
    form.agence_retour_id ||= vehicule.value.agence?.id ?? null;
    document.title = `${mode.value === "location" ? "Louer" : "Réserver"} ${vehicule.value.nom} · Locavia`;
    calcul.value = true;
    await calculer();
  } catch (e) {
    erreurChargement.value = e.statut === 404 ? "Ce véhicule n'existe pas ou n'est plus proposé." : "Impossible de charger la réservation. Vérifiez votre connexion et réessayez.";
  }
}

charger();
onBeforeUnmount(() => { clearTimeout(minuteur); controleur?.abort(); });
</script>

<style scoped>
.tunnel { width: min(1240px, 100% - 2 * var(--gutter)); margin: 0 auto; padding: clamp(7rem, 12vw, 9rem) 0 7rem; }
.tunnel__etat { display: grid; justify-items: start; gap: 1.2rem; min-height: 50vh; align-content: center; }
.tunnel__etat h1 { font-size: clamp(1.8rem, 4vw, 3rem); }

.tunnel__retour { font-size: 0.9rem; font-weight: 700; color: var(--muted); }
.tunnel__retour:hover { color: var(--accent-text); }
.tunnel__titre { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1.2rem; margin: 1rem 0 2rem; }
.tunnel__titre h1 { font-size: clamp(2rem, 5vw, 3.6rem); line-height: 1; letter-spacing: -0.03em; }
.tunnel__titre h1 .font-serif-accent { display: block; color: var(--accent-text); font-size: 0.8em; }

.mode-switch { display: inline-flex; padding: 4px; border: 1px solid var(--line-strong); border-radius: 999px; background: var(--surface); }
.mode-switch button { min-height: 40px; padding: 0 1rem; border-radius: 999px; font-size: 0.86rem; font-weight: 700; color: var(--muted); transition: background-color 250ms ease, color 250ms ease; }
.mode-switch button[aria-pressed="true"] { background: var(--accent); color: var(--accent-ink); }

.etapes { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-bottom: 2rem; counter-reset: etape; }
.etapes li { position: relative; }
.etapes button { display: flex; width: 100%; align-items: center; gap: 0.6rem; padding: 0.75rem 0 0.5rem; border-top: 2px solid var(--line-strong); font-size: 0.85rem; font-weight: 700; color: var(--muted); text-align: left; transition: color 250ms ease, border-color 250ms ease; }
.etapes button:disabled { cursor: default; opacity: 0.6; }
.etapes .is-done button, .etapes .is-current button { border-color: var(--accent); color: var(--text); }
.etapes__num { display: grid; width: 1.7rem; height: 1.7rem; flex: none; place-items: center; border: 1px solid currentColor; border-radius: 50%; font-size: 0.78rem; }
.etapes .is-current .etapes__num, .etapes .is-done .etapes__num { border-color: var(--accent); background: var(--accent); color: var(--accent-ink); }

.tunnel__grid { display: grid; gap: 2rem; align-items: start; }
.tunnel__main { display: grid; gap: 1.5rem; min-width: 0; }
.panneau { display: grid; gap: 1.1rem; }
.panneau h2 { margin-top: 0.6rem; font-size: clamp(1.3rem, 2.4vw, 1.7rem); }
.form-row--2 { grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr)); }
.form-field input[readonly] { color: var(--muted); }

.lieu { display: grid; gap: 1rem; margin-top: 0.6rem; }
.lieu__titre { margin-top: 0.6rem; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.choix { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr)); gap: 0.8rem; }
.choix__carte, .protection { position: relative; display: grid; gap: 0.3rem; padding: 1.1rem 1.2rem; border: 1px solid var(--line-strong); border-radius: 18px; background: var(--surface); cursor: pointer; transition: border-color 250ms ease, box-shadow 250ms ease, transform 250ms var(--ease-out); }
.choix__carte:hover, .protection:hover { transform: translateY(-2px); }
.choix__carte input, .protection input { position: absolute; opacity: 0; pointer-events: none; }
.choix__carte:has(input:focus-visible), .protection:has(input:focus-visible) { outline: 2px solid var(--accent); outline-offset: 2px; }
.choix__carte.is-on, .protection.is-on { border-color: var(--accent); box-shadow: inset 0 0 0 1px var(--accent); }
.choix__carte.is-off { cursor: not-allowed; opacity: 0.5; }
.choix__carte span { font-size: 0.86rem; color: var(--muted); }
.choix__carte em { font-style: normal; font-size: 0.86rem; font-weight: 800; color: var(--accent-text); }

.protections { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(210px, 100%), 1fr)); gap: 0.8rem; }
.protection strong { font-family: var(--font-display); font-size: 1.2rem; }
.protection__badge { justify-self: start; padding: 0.2rem 0.6rem; border-radius: 999px; background: var(--accent); color: var(--accent-ink); font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; }
.protection__prix { font-weight: 800; color: var(--accent-text); }
.protection__franchise { font-size: 0.84rem; color: var(--muted); }
.protection ul { display: grid; gap: 0.25rem; margin-top: 0.4rem; font-size: 0.84rem; }
.protection li::before { content: "✓ "; color: var(--accent-text); }

.interrupteur { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.2rem; border: 1px solid var(--line-strong); border-radius: 18px; background: var(--surface); cursor: pointer; transition: border-color 250ms ease; }
.interrupteur.is-on { border-color: var(--accent); }
.interrupteur input { position: absolute; opacity: 0; }
.interrupteur:has(input:focus-visible) { outline: 2px solid var(--accent); outline-offset: 2px; }
.interrupteur__piste { position: relative; width: 48px; height: 28px; flex: none; border-radius: 999px; background: var(--line-strong); transition: background-color 250ms ease; }
.interrupteur__piste span { position: absolute; top: 3px; left: 3px; width: 22px; height: 22px; border-radius: 50%; background: var(--surface); box-shadow: 0 1px 3px oklch(0 0 0 / 0.3); transition: transform 300ms var(--ease-out); }
.interrupteur.is-on .interrupteur__piste { background: var(--accent); }
.interrupteur.is-on .interrupteur__piste span { transform: translateX(20px); }
.interrupteur small { display: block; margin-top: 0.2rem; font-size: 0.84rem; color: var(--muted); }

.extras { display: grid; gap: 0.6rem; }
.extra { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.9rem 1.1rem; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); transition: border-color 250ms ease; }
.extra.is-on { border-color: var(--accent); }
.extra > div:first-child { display: grid; gap: 0.15rem; min-width: 0; }
.extra span { font-size: 0.84rem; color: var(--muted); }
.extra em { font-style: normal; font-size: 0.84rem; font-weight: 700; color: var(--accent-text); }
.stepper { display: flex; flex: none; align-items: center; gap: 0.3rem; }
.stepper button { display: grid; width: 40px; height: 40px; place-items: center; border: 1px solid var(--line-strong); border-radius: 50%; font-size: 1.2rem; transition: border-color 200ms ease, transform 150ms ease; }
.stepper button:not(:disabled):hover { border-color: var(--accent); }
.stepper button:not(:disabled):active { transform: scale(0.9); }
.stepper button:disabled { opacity: 0.35; }
.stepper output { min-width: 1.6rem; text-align: center; font-weight: 800; font-variant-numeric: tabular-nums; }

.promo { display: flex; gap: 0.6rem; }
.promo .form-field { flex: 1; }
.promo__ok { font-weight: 700; color: var(--accent-text); }

.info { padding: 0.9rem 1.1rem; border-radius: 14px; background: var(--surface-2); font-size: 0.92rem; line-height: 1.55; }

.verif { display: grid; border: 1px solid var(--line); border-radius: 18px; background: var(--surface); }
.verif div { display: grid; grid-template-columns: 7rem 1fr auto; gap: 1rem; align-items: baseline; padding: 0.9rem 1.1rem; border-bottom: 1px solid var(--line); font-size: 0.92rem; }
.verif div:last-child { border-bottom: 0; }
.verif dt { font-size: 0.72rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.verif dd { min-width: 0; overflow-wrap: anywhere; }
.etapes-suivantes { padding: 1.1rem 1.2rem; border-left: 3px solid var(--accent); background: var(--surface-2); border-radius: 0 14px 14px 0; font-size: 0.92rem; }
.etapes-suivantes ol { display: grid; gap: 0.3rem; margin-top: 0.4rem; padding-left: 1.2rem; list-style: decimal; }
.form-check.has-error { color: oklch(0.68 0.19 25); }

.tunnel__nav { display: flex; justify-content: space-between; gap: 1rem; padding-top: 0.5rem; }
.tunnel__suivant { margin-left: auto; }

.barre-mobile { position: fixed; inset: auto 0 0; z-index: 90; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.8rem var(--gutter) calc(0.8rem + env(safe-area-inset-bottom)); border-top: 1px solid var(--line); background: color-mix(in oklch, var(--bg) 92%, transparent); backdrop-filter: blur(12px); }
.barre-mobile__total { margin-right: auto; }
.barre-mobile__retour { display: grid; width: 46px; height: 46px; flex: none; place-items: center; border: 1px solid var(--line-strong); border-radius: 50%; font-size: 1.1rem; }
.barre-mobile span { display: block; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.barre-mobile strong { font-family: var(--font-display); font-size: 1.25rem; font-variant-numeric: tabular-nums; }

/* Passage d'une étape à l'autre */
.etape-avant-enter-active, .etape-avant-leave-active, .etape-arriere-enter-active, .etape-arriere-leave-active { transition: opacity 220ms ease, transform 280ms var(--ease-out); }
.etape-avant-enter-from, .etape-arriere-leave-to { opacity: 0; transform: translateX(28px); }
.etape-avant-leave-to, .etape-arriere-enter-from { opacity: 0; transform: translateX(-28px); }

@media (min-width: 980px) {
  .tunnel__grid { grid-template-columns: minmax(0, 1fr) 380px; gap: 3rem; }
  .tunnel__recap { position: sticky; top: 100px; }
  .barre-mobile { display: none; }
}
@media (max-width: 979px) {
  .tunnel__nav { display: none; }
  .tunnel__recap { order: 2; }
}
@media (max-width: 640px) {
  .etapes__nom { display: none; }
  .etapes .is-current .etapes__nom { display: inline; }
  .etapes { grid-template-columns: auto auto auto 1fr; }
  .verif div { grid-template-columns: 1fr auto; }
  .verif dd { grid-column: 1 / -1; grid-row: 2; }
}
@media (prefers-reduced-motion: reduce) {
  .etape-avant-enter-active, .etape-avant-leave-active, .etape-arriere-enter-active, .etape-arriere-leave-active { transition: opacity 150ms ease; transform: none; }
  .choix__carte:hover, .protection:hover { transform: none; }
}
</style>
