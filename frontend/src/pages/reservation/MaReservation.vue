<template>
  <section class="suivi" data-motion="manual">
    <!-- Liste des réservations faites sur cet appareil (page sans référence) -->
    <template v-if="!reference">
      <p class="eyebrow">Mes réservations</p>
      <h1 class="suivi__titre">Retrouvez votre réservation</h1>
      <p class="suivi__intro">
        Le lien de suivi vous a été envoyé par e-mail. Les réservations faites sur cet appareil apparaissent aussi ci-dessous.
        <template v-if="!auth.connecte"> Avec un compte, elles vous suivent partout.</template>
      </p>
      <ul v-if="recentes.length" class="recentes">
        <li v-for="r in recentes" :key="r.reference">
          <router-link :to="{ name: 'MaReservation', params: { reference: r.reference }, query: { t: r.token } }">
            <strong>{{ r.reference }}</strong><span>{{ r.vehicule }}</span><span>{{ dateHeure(r.debut) }}</span><span aria-hidden="true">→</span>
          </router-link>
        </li>
      </ul>
      <p v-else class="info">Aucune réservation sur cet appareil pour l'instant.</p>
      <router-link v-if="auth.connecte" :to="{ name: 'MesReservations' }" class="btn btn-primary">Toutes les réservations de mon compte <span class="btn-arrow" aria-hidden="true">→</span></router-link>

      <!-- Lien perdu : renvoi par e-mail (la réponse est la même que l'adresse soit connue ou non) -->
      <form class="retrouver" novalidate @submit.prevent="envoyerLiens">
        <div class="retrouver__texte">
          <h2>Vous avez perdu le lien ?</h2>
          <p>Indiquez l'adresse e-mail utilisée pour réserver : nous vous renvoyons les liens de vos réservations des 3 derniers mois.</p>
        </div>
        <Transition name="retrouver" mode="out-in">
          <p v-if="liensEnvoyes" key="ok" class="form-alert form-alert--success retrouver__ok" role="status">{{ liensEnvoyes }}</p>
          <div v-else key="form" class="retrouver__champ">
            <label class="form-field" :class="{ 'has-error': erreurLiens }">
              <span>Adresse e-mail</span>
              <input v-model.trim="emailLiens" type="email" inputmode="email" autocomplete="email" placeholder="vous@exemple.com" @input="erreurLiens = ''" />
              <span v-if="erreurLiens" class="form-field__error" role="alert">{{ erreurLiens }}</span>
            </label>
            <button type="submit" class="btn btn-primary" :disabled="envoiLiens">{{ envoiLiens ? "Envoi…" : "Recevoir mes liens" }}</button>
          </div>
        </Transition>
      </form>

      <router-link :to="{ name: 'PageVehicules' }" class="btn btn-ghost">Choisir une voiture <span class="btn-arrow" aria-hidden="true">→</span></router-link>
    </template>

    <div v-else-if="chargement" class="suivi__squelette" aria-busy="true" aria-label="Chargement de la réservation">
      <span></span><span></span><span></span>
    </div>

    <div v-else-if="erreur" class="suivi__etat">
      <p class="eyebrow">Réservation introuvable</p>
      <h1 class="suivi__titre">{{ erreur }}</h1>
      <div class="suivi__actions">
        <router-link v-if="auth.connecte" :to="{ name: 'MesReservations' }" class="btn btn-ghost">Mes réservations</router-link>
        <router-link v-else :to="{ name: 'MaReservation' }" class="btn btn-ghost">Mes réservations sur cet appareil</router-link>
        <router-link v-if="!auth.connecte" :to="{ name: 'Connexion', query: { redirect: route.fullPath } }" class="btn btn-primary">Se connecter</router-link>
      </div>
    </div>

    <template v-else-if="r">
      <header class="suivi__head" :class="{ 'is-nouveau': nouveau }">
        <svg v-if="(nouveau && actif) || vientDePayer" :key="vientDePayer ? 'paye' : 'enregistre'" class="coche" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" /><path d="M15 27l7 7 15-16" /></svg>
        <p class="eyebrow">{{ vientDePayer ? "Paiement reçu" : nouveau && r.payable ? "C'est presque fini" : r.mode_libelle }}</p>
        <h1 class="suivi__titre">{{ titre }}</h1>
        <div class="reference">
          <span>Référence</span>
          <strong>{{ r.reference }}</strong>
          <button type="button" class="form-link" @click="copier(r.reference, 'reference')">{{ copie === "reference" ? "Copiée ✓" : "Copier" }}</button>
        </div>
        <p v-if="nouveau && !vientDePayer" class="suivi__email">Le lien de suivi a aussi été envoyé à <strong>{{ r.conducteur?.email }}</strong>.</p>
        <p v-else-if="vientDePayer" class="suivi__email">La confirmation et l'invitation d'agenda arrivent par e-mail à <strong>{{ r.conducteur?.email }}</strong>.</p>
      </header>

      <!-- Paiement à faire avant l'échéance -->
      <div v-if="r.payable" class="paiement" :class="{ 'is-urgent': reste < 5 * 60 }">
        <div v-if="reste > 0">
          <p class="paiement__titre">La voiture vous est réservée encore <strong>{{ compteur }}</strong></p>
          <p>Réglez {{ formatPrix(r.total) }} avant {{ heure(r.a_payer_avant) }} pour confirmer. Passé ce délai, elle est remise en location.</p>
        </div>
        <div v-else>
          <p class="paiement__titre"><strong>Le délai de paiement est dépassé.</strong></p>
          <p>Vous pouvez encore payer : si la voiture est toujours libre sur vos dates, elle est à vous. Sinon, rien ne sera débité.</p>
        </div>
        <button type="button" class="btn btn-primary" @click="paiementOuvert = true">Payer {{ formatPrix(r.total) }}</button>
      </div>

      <!-- Paiement reçu -->
      <div v-for="p in r.paiements" :key="p.reference" class="paye">
        <span class="paye__pastille" aria-hidden="true">✓</span>
        <div>
          <p class="paye__titre">{{ p.statut === "rembourse" ? "Remboursé" : "Payé" }} {{ formatPrix(p.montant, "XOF") }} par {{ p.methode_libelle }}{{ p.telephone ? ` (${p.telephone})` : "" }}{{ p.carte ? ` (${p.carte})` : "" }}</p>
          <p>Le {{ dateHeure(p.paye_le) }} · reçu n° {{ p.reference }}<template v-if="p.rembourse"> · {{ formatPrix(p.rembourse, "XOF") }} remboursés</template><template v-if="p.simulation"> · paiement de démonstration</template></p>
        </div>
        <router-link :to="{ name: 'Recu', params: { reference: r.reference }, query: token ? { t: token } : {} }" class="btn btn-ghost">Voir le reçu</router-link>
      </div>
      <p v-if="messageAnnulation" class="form-alert form-alert--success" role="status">{{ messageAnnulation }} Un e-mail de confirmation vous a été envoyé.</p>
      <p v-if="r.statut === 'annulee' && !r.payable" class="form-alert form-alert--error">
        Cette réservation a été annulée{{ r.annulee_le ? ` le ${dateHeure(r.annulee_le)}` : "" }}.
        <template v-if="r.statut_paiement === 'rembourse'"> Remboursement intégral en cours (3 à 7 jours ouvrés).</template>
        <template v-else-if="r.statut_paiement === 'partiellement_rembourse'"> Remboursement partiel en cours (3 à 7 jours ouvrés).</template>
        <router-link :to="{ name: 'Reservation', params: { id: r.vehicule.slug } }" class="form-link">Refaire une réservation</router-link>
      </p>

      <ol class="frise" aria-label="Avancement">
        <li v-for="(e, i) in FRISE" :key="e" :class="{ 'is-done': i < etapeFrise, 'is-current': i === etapeFrise }">{{ e }}</li>
      </ol>

      <div class="suivi__grid">
        <div class="suivi__main">
          <article class="carte carte--vehicule">
            <img v-if="r.vehicule?.photo" :src="r.vehicule.photo" :alt="r.vehicule.nom" loading="lazy" />
            <div>
              <p class="carte__kicker">{{ r.vehicule?.categorie }}</p>
              <h2>{{ r.vehicule?.nom }}</h2>
              <p>{{ r.nb_jours }} jour{{ r.nb_jours > 1 ? "s" : "" }}{{ r.avec_chauffeur ? " · avec chauffeur" : "" }} · {{ r.km_inclus ? `${r.km_inclus} km inclus` : "kilométrage illimité" }}</p>
            </div>
          </article>

          <div class="trajet">
            <article class="carte">
              <p class="carte__kicker">Départ</p>
              <p class="carte__date">{{ dateHeure(r.debut) }}</p>
              <template v-if="r.livraison"><p><strong>Livraison</strong> à {{ r.adresse_livraison }}</p></template>
              <template v-else-if="r.agence_depart">
                <p><strong>{{ r.agence_depart.nom }}</strong><br />{{ r.agence_depart.adresse }}</p>
                <a :href="carte(r.agence_depart)" target="_blank" rel="noopener" class="form-link">Itinéraire</a>
              </template>
            </article>
            <article class="carte">
              <p class="carte__kicker">Retour</p>
              <p class="carte__date">{{ dateHeure(r.fin) }}</p>
              <template v-if="r.recuperation"><p><strong>Récupération</strong> à {{ r.adresse_recuperation }}</p></template>
              <template v-else-if="r.agence_retour">
                <p><strong>{{ r.agence_retour.nom }}</strong><br />{{ r.agence_retour.adresse }}</p>
                <a :href="carte(r.agence_retour)" target="_blank" rel="noopener" class="form-link">Itinéraire</a>
              </template>
            </article>
          </div>

          <article class="carte">
            <p class="carte__kicker">Conducteur</p>
            <p>{{ r.conducteur.prenom }} {{ r.conducteur.nom }} · {{ r.conducteur.telephone }} · {{ r.conducteur.email }}</p>
            <p class="carte__note">À présenter en agence : pièce d'identité et permis de conduire{{ r.avec_chauffeur ? " (pas de permis nécessaire avec chauffeur)" : "" }}.</p>
          </article>

          <div class="suivi__actions">
            <button type="button" class="btn btn-ghost" @click="agenda">Ajouter à mon agenda</button>
            <button type="button" class="btn btn-ghost" @click="copier(lienSuivi, 'lien')">{{ copie === "lien" ? "Lien copié ✓" : "Copier le lien de suivi" }}</button>
            <button type="button" class="btn btn-ghost" @click="imprimer">Imprimer</button>
          </div>

          <!-- Annulation en libre-service : les conditions sont affichées avant de confirmer -->
          <div v-if="r.annulation?.possible" class="annuler">
            <div>
              <p class="annuler__titre">Vos plans changent ?</p>
              <p v-if="!r.annulation.montant_paye">Annulation gratuite tant que vous n'avez pas payé.</p>
              <p v-else-if="r.annulation.gratuite">Annulation gratuite et remboursement intégral jusqu'au {{ dateHeure(r.annulation.limite_gratuite) }}.</p>
              <p v-else>L'annulation reste possible : {{ formatPrix(r.annulation.frais, "XOF") }} seront retenus, {{ formatPrix(r.annulation.remboursement, "XOF") }} remboursés.</p>
            </div>
            <button type="button" class="btn btn-ghost annuler__btn" @click="annulationOuverte = true">Annuler la réservation</button>
          </div>
        </div>

        <aside class="carte prix" aria-label="Détail du prix">
          <p class="carte__kicker">Détail du prix</p>
          <ul>
            <li><span>Location {{ r.nb_jours }} j × {{ formatPrix(r.montants.prix_jour) }}</span><span>{{ formatPrix(r.montants.sous_total_location) }}</span></li>
            <li v-if="r.montants.remise_duree" class="is-remise"><span>Remise durée</span><span>−{{ formatPrix(r.montants.remise_duree) }}</span></li>
            <li v-for="x in r.extras" :key="x.nom"><span>{{ x.nom }}{{ x.quantite > 1 ? ` × ${x.quantite}` : "" }}</span><span>{{ formatPrix(x.total) }}</span></li>
            <li v-if="r.assurance"><span>Protection {{ r.assurance.nom }}</span><span>{{ r.montants.total_assurance ? formatPrix(r.montants.total_assurance) : "incluse" }}</span></li>
            <li v-if="r.montants.total_chauffeur"><span>Chauffeur</span><span>{{ formatPrix(r.montants.total_chauffeur) }}</span></li>
            <li v-if="r.montants.frais_livraison"><span>Livraison</span><span>{{ formatPrix(r.montants.frais_livraison) }}</span></li>
            <li v-if="r.montants.frais_retour"><span>{{ r.recuperation ? "Récupération" : "Retour autre agence" }}</span><span>{{ formatPrix(r.montants.frais_retour) }}</span></li>
            <li v-if="r.montants.remise_promo" class="is-remise"><span>Code promo</span><span>−{{ formatPrix(r.montants.remise_promo) }}</span></li>
          </ul>
          <p class="prix__total"><span>Total</span><strong>{{ formatPrix(r.total) }}</strong></p>
          <p class="carte__note">Caution de {{ formatPrix(r.caution) }} bloquée au départ, restituée au retour.</p>
          <p v-if="r.assurance" class="carte__note">Franchise : {{ r.assurance.franchise ? formatPrix(r.assurance.franchise) : "aucune" }}.</p>
          <p v-if="r.annulation_gratuite_jusqu_au" class="carte__note">Annulation gratuite jusqu'au {{ dateHeure(r.annulation_gratuite_jusqu_au) }}.</p>
        </aside>
      </div>

      <FenetreAnnulation v-if="annulationOuverte" :reservation="r" :token="token" @fermer="annulationOuverte = false" @annulee="apresAnnulation" />
      <FenetrePaiement v-if="paiementOuvert" :reservation="r" :token="token" :moyens="moyens" @fermer="paiementOuvert = false" @paye="apresPaiement" />
    </template>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { referentiel } from "../../api/catalogue";
import { jetonMemorise, memoriserReservation, reservations, reservationsRecentes } from "../../api/reservations";
import FenetreAnnulation from "../../components/reservation/FenetreAnnulation.vue";
import FenetrePaiement from "../../components/reservation/FenetrePaiement.vue";
import { useAuthStore } from "../../stores/auth";
import { dateHeure, formatPrix } from "../../utils/format";

const FRISE = ["Enregistrée", "Payée", "Confirmée", "En cours", "Terminée"];

const route = useRoute();
const auth = useAuthStore();
const reference = computed(() => String(route.params.reference || "").toUpperCase());
const token = computed(() => String(route.query.t || "") || jetonMemorise(reference.value));
const nouveau = computed(() => route.query.nouveau === "1");

const r = ref(null);
const chargement = ref(false);
const erreur = ref("");
const copie = ref("");
const maintenant = ref(Date.now());
const recentes = ref(reservationsRecentes());
const paiementOuvert = ref(false);
const vientDePayer = ref(false);
const moyens = ref([]);
referentiel.config().then((c) => { moyens.value = c.paiement?.moyens || []; }).catch(() => {});

const annulationOuverte = ref(false);
const messageAnnulation = ref("");
function apresAnnulation(rep) {
  annulationOuverte.value = false;
  r.value = rep.data;
  vientDePayer.value = false;
  messageAnnulation.value = rep.message;
  window.scrollTo({ top: 0, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
}

function apresPaiement(donnees) {
  paiementOuvert.value = false;
  if (donnees) r.value = donnees;
  vientDePayer.value = true;
  window.scrollTo({ top: 0, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
}

const actif = computed(() => r.value && !["annulee", "refusee"].includes(r.value.statut));
const reste = computed(() => (r.value?.a_payer_avant ? Math.max(0, Math.floor((new Date(r.value.a_payer_avant) - maintenant.value) / 1000)) : 0));
const compteur = computed(() => `${String(Math.floor(reste.value / 60)).padStart(2, "0")} min ${String(reste.value % 60).padStart(2, "0")} s`);
const etapeFrise = computed(() => {
  if (!r.value) return 0;
  return { en_attente: r.value.statut_paiement === "paye" ? 1 : 0, confirmee: 2, en_cours: 3, terminee: 4 }[r.value.statut] ?? 0;
});
const titre = computed(() => {
  if (!r.value) return "";
  if (vientDePayer.value) return `C'est confirmé : votre ${r.value.vehicule?.nom} vous attend.`;
  if (r.value.statut === "annulee") return r.value.payable ? "Délai de paiement dépassé" : "Réservation annulée";
  if (nouveau.value && actif.value) return `Votre ${r.value.vehicule?.nom} vous attend.`;
  return `${r.value.statut_libelle} · ${r.value.vehicule?.nom}`;
});
const lienSuivi = computed(() => `${location.origin}/ma-reservation/${reference.value}?t=${token.value}`);

const heure = (iso) => new Date(iso).toLocaleTimeString("fr-FR", { timeZone: "Africa/Abidjan", hour: "2-digit", minute: "2-digit" });
const carte = (a) => (a.latitude ? `https://www.google.com/maps/dir/?api=1&destination=${a.latitude},${a.longitude}` : `https://www.google.com/maps/search/${encodeURIComponent(`${a.nom} ${a.adresse} Abidjan`)}`);

// Compte à rebours : une fois par seconde ; à l'échéance, on recharge UNE fois pour afficher le nouveau statut.
let echeanceVue = "";
const minuterie = setInterval(() => {
  maintenant.value = Date.now();
  const echeance = r.value?.a_payer_avant;
  if (echeance && reste.value === 0 && echeance !== echeanceVue && !chargement.value) {
    echeanceVue = echeance;
    charger(true);
  }
}, 1000);
onBeforeUnmount(() => clearInterval(minuterie));

async function charger(silencieux = false) {
  if (!reference.value) return;
  if (!silencieux) chargement.value = true;
  erreur.value = "";
  try {
    if (!auth.charge) await auth.charger().catch(() => {});
    r.value = await reservations.suivre(reference.value, token.value);
    if (token.value) memoriserReservation({ reference: r.value.reference, token: token.value, vehicule: r.value.vehicule?.nom, debut: r.value.debut });
    document.title = `Réservation ${r.value.reference} · Locavia`;
  } catch (e) {
    erreur.value = e.statut === 404 ? "Nous ne trouvons pas cette réservation avec ce lien. Vérifiez le lien reçu par e-mail." : e.message || "Impossible de charger la réservation.";
  } finally {
    chargement.value = false;
  }
}

watch(reference, () => { r.value = null; messageAnnulation.value = ""; charger(); }, { immediate: true });

async function copier(texte, quoi) {
  try {
    await navigator.clipboard.writeText(texte);
    copie.value = quoi;
    setTimeout(() => { if (copie.value === quoi) copie.value = ""; }, 2000);
  } catch {
    window.prompt("Copiez ce texte :", texte);
  }
}

/** Fichier .ics : la prise en charge et le retour s'ajoutent à l'agenda du téléphone. */
function agenda() {
  const v = r.value;
  const f = (iso) => new Date(iso).toISOString().replace(/[-:]/g, "").replace(/\.\d{3}/, "");
  const lieu = (agence, adresse) => (adresse || (agence ? `${agence.nom}, ${agence.adresse}, Abidjan` : "")).replace(/[,;]/g, "\\$&");
  const evenement = (id, debut, titreEv, endroit) => [
    "BEGIN:VEVENT", `UID:${v.reference}-${id}@locavia`, `DTSTAMP:${f(new Date().toISOString())}`,
    `DTSTART:${f(debut)}`, `DTEND:${f(new Date(new Date(debut).getTime() + 30 * 60000).toISOString())}`,
    `SUMMARY:${titreEv}`, `LOCATION:${endroit}`, `DESCRIPTION:Réservation ${v.reference} · ${lienSuivi.value}`, "END:VEVENT",
  ];
  const ics = [
    "BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//Locavia//Reservation//FR",
    ...evenement("depart", v.debut, `Locavia : prise en charge ${v.vehicule.nom}`, lieu(v.agence_depart, v.livraison && v.adresse_livraison)),
    ...evenement("retour", v.fin, `Locavia : retour ${v.vehicule.nom}`, lieu(v.agence_retour, v.recuperation && v.adresse_recuperation)),
    "END:VCALENDAR",
  ].join("\r\n");
  const url = URL.createObjectURL(new Blob([ics], { type: "text/calendar;charset=utf-8" }));
  const a = Object.assign(document.createElement("a"), { href: url, download: `locavia-${v.reference}.ics` });
  a.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

const imprimer = () => window.print();

// --- Retrouver ses réservations par e-mail ---
const emailLiens = ref(auth.user?.email || "");
const erreurLiens = ref("");
const liensEnvoyes = ref("");
const envoiLiens = ref(false);
watch(() => auth.user?.email, (email) => { if (email && !emailLiens.value) emailLiens.value = email; });

async function envoyerLiens() {
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailLiens.value)) {
    erreurLiens.value = "Indiquez une adresse e-mail valide.";
    return;
  }
  envoiLiens.value = true;
  try {
    liensEnvoyes.value = (await reservations.retrouver(emailLiens.value)).message;
  } catch (e) {
    erreurLiens.value = e.champs?.email?.[0] || e.message || "L'envoi n'a pas abouti. Réessayez.";
  } finally {
    envoiLiens.value = false;
  }
}
</script>

<style scoped>
.suivi { display: grid; gap: 1.6rem; width: min(1180px, 100% - 2 * var(--gutter)); margin: 0 auto; padding: clamp(7rem, 12vw, 9rem) 0 6rem; }
.suivi__titre { font-size: clamp(2rem, 5vw, 3.6rem); line-height: 1.02; letter-spacing: -0.03em; }
.suivi__intro { max-width: 60ch; color: var(--muted); line-height: 1.6; }
.suivi > .btn { justify-self: start; }
.annuler { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.3rem; border: 1px dashed var(--line-strong); border-radius: 18px; color: var(--muted); font-size: 0.92rem; }
.annuler__titre { margin-bottom: 0.2rem; font-weight: 700; color: var(--text); }
.annuler__btn { flex: none; }
.suivi__email { color: var(--muted); font-size: 0.95rem; }
.suivi__email strong { color: var(--text); }

.retrouver { display: grid; grid-template-columns: 1fr 1.1fr; gap: 1.5rem 2.5rem; align-items: end; padding: clamp(1.3rem, 3vw, 2rem); border: 1px solid var(--line); border-radius: 22px; background: var(--surface); }
.retrouver h2 { font-size: clamp(1.25rem, 2.4vw, 1.6rem); line-height: 1.15; }
.retrouver__texte p { margin-top: 0.5rem; color: var(--muted); line-height: 1.55; }
.retrouver__champ { display: grid; grid-template-columns: 1fr auto; gap: 0.8rem; align-items: end; }
.retrouver__ok { margin: 0; }
.retrouver-enter-active, .retrouver-leave-active { transition: opacity 250ms ease, transform 250ms var(--ease-out); }
.retrouver-enter-from { opacity: 0; transform: translateY(8px); }
.retrouver-leave-to { opacity: 0; }
@media (max-width: 760px) {
  .retrouver, .retrouver__champ { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
  .retrouver-enter-active, .retrouver-leave-active { transition: none; }
}
.suivi__etat { display: grid; gap: 1.2rem; min-height: 45vh; align-content: center; }
.suivi__actions { display: flex; flex-wrap: wrap; gap: 0.7rem; }

.suivi__squelette { display: grid; gap: 1rem; }
.suivi__squelette span { height: 3rem; border-radius: 14px; background: linear-gradient(90deg, var(--surface), var(--surface-2), var(--surface)); background-size: 200% 100%; animation: suivi-shimmer 1.2s linear infinite; }
.suivi__squelette span:first-child { width: 60%; height: 4rem; }
@keyframes suivi-shimmer { to { background-position: -200% 0; } }

.suivi__head { display: grid; justify-items: start; gap: 0.9rem; }
.coche { width: 64px; height: 64px; }
.coche circle { fill: none; stroke: var(--accent); stroke-width: 2; stroke-dasharray: 151; stroke-dashoffset: 151; animation: trace 700ms var(--ease-out) forwards; }
.coche path { fill: none; stroke: var(--accent-text); stroke-width: 3.5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 40; stroke-dashoffset: 40; animation: trace 450ms 550ms var(--ease-out) forwards; }
@keyframes trace { to { stroke-dashoffset: 0; } }
.is-nouveau .suivi__titre { animation: monte 700ms 200ms var(--ease-out) both; }
@keyframes monte { from { opacity: 0; transform: translateY(24px); } }

.reference { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.8rem; padding: 0.7rem 1.1rem; border: 1px dashed var(--line-strong); border-radius: 14px; }
.reference span { font-size: 0.7rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.reference strong { font-family: var(--font-display); font-size: 1.5rem; letter-spacing: 0.06em; }

.paiement { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.2rem; padding: 1.3rem 1.5rem; border: 1px solid var(--accent); border-radius: 20px; background: color-mix(in oklch, var(--accent) 10%, var(--surface)); }
.paiement > div { display: grid; gap: 0.3rem; max-width: 60ch; }
.paiement__titre { font-size: 1.1rem; }
.paiement__titre strong { font-variant-numeric: tabular-nums; color: var(--accent-text); }
.paiement.is-urgent .paiement__titre strong { color: oklch(0.68 0.19 25); }
.paiement p:last-child { font-size: 0.9rem; color: var(--muted); }
.paye { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 1.1rem 1.3rem; border: 1px solid var(--line); border-radius: 20px; background: var(--surface); }
.paye > div { flex: 1; min-width: 220px; display: grid; gap: 0.2rem; }
.paye__pastille { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border-radius: 50%; background: var(--accent); color: var(--accent-ink); font-weight: 900; }
.paye__titre { font-weight: 700; }
.paye p:last-child { font-size: 0.86rem; color: var(--muted); }

.frise { display: grid; grid-template-columns: repeat(5, 1fr); gap: 0.4rem; font-size: 0.78rem; font-weight: 700; color: var(--muted); }
.frise li { padding-top: 0.6rem; border-top: 3px solid var(--line-strong); }
.frise .is-done { border-color: var(--accent); color: var(--text); }
.frise .is-current { border-color: var(--accent); color: var(--accent-text); }

.suivi__grid { display: grid; gap: 1.4rem; align-items: start; }
.suivi__main { display: grid; gap: 1rem; min-width: 0; }
.carte { display: grid; gap: 0.5rem; padding: 1.3rem 1.4rem; border: 1px solid var(--line); border-radius: 20px; background: var(--surface); }
.carte__kicker { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--accent-text); }
.carte__date { font-family: var(--font-display); font-size: 1.25rem; font-weight: 700; }
.carte__note { font-size: 0.84rem; color: var(--muted); }
.carte--vehicule { grid-template-columns: auto 1fr; align-items: center; gap: 1.2rem; }
.carte--vehicule img { width: clamp(110px, 22vw, 180px); aspect-ratio: 3 / 2; border-radius: 14px; object-fit: cover; }
.carte--vehicule h2 { font-size: clamp(1.3rem, 2.6vw, 1.8rem); }
.carte--vehicule p:last-child { color: var(--muted); font-size: 0.9rem; }
.trajet { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr)); gap: 1rem; }

.prix ul { display: grid; gap: 0.5rem; font-size: 0.92rem; }
.prix li { display: flex; justify-content: space-between; gap: 1rem; }
.prix li span:last-child { flex: none; font-weight: 600; font-variant-numeric: tabular-nums; }
.prix .is-remise { color: var(--accent-text); }
.prix__total { display: flex; align-items: baseline; justify-content: space-between; padding-top: 0.9rem; border-top: 1px solid var(--line-strong); }
.prix__total span { font-size: 0.75rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted); }
.prix__total strong { font-family: var(--font-display); font-size: 1.8rem; letter-spacing: -0.03em; }

.recentes { display: grid; gap: 0.6rem; }
.recentes a { display: grid; grid-template-columns: auto 1fr auto auto; gap: 1rem; align-items: center; padding: 1rem 1.2rem; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); transition: border-color 250ms ease; }
.recentes a:hover { border-color: var(--accent); }
.recentes strong { font-family: var(--font-display); letter-spacing: 0.05em; }
.recentes span { color: var(--muted); font-size: 0.9rem; }
.info { padding: 0.9rem 1.1rem; border-radius: 14px; background: var(--surface-2); }

@media (min-width: 980px) {
  .suivi__grid { grid-template-columns: minmax(0, 1fr) 360px; }
  .prix { position: sticky; top: 100px; }
}
@media (max-width: 640px) {
  .frise { font-size: 0.66rem; }
  .recentes a { grid-template-columns: 1fr auto; }
  .recentes a span:nth-of-type(2) { display: none; }
}
@media (prefers-reduced-motion: reduce) {
  .coche circle, .coche path { animation: none; stroke-dashoffset: 0; }
  .is-nouveau .suivi__titre { animation: none; }
  .suivi__squelette span { animation: none; }
}
@media print {
  .suivi__actions, .paiement button, .annuler { display: none; }
}
</style>
