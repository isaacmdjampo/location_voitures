<template>
  <div class="compte">
    <header class="compte__head">
      <div class="compte__avatar" aria-hidden="true">{{ auth.initiales }}</div>
      <div>
        <p class="eyebrow">Mon espace</p>
        <h1 class="compte__title">Bonjour {{ auth.user?.prenom }}.</h1>
        <p class="compte__sub">Membre depuis {{ membreDepuis }}</p>
      </div>
      <button type="button" class="btn btn-ghost compte__logout" :disabled="sortie" @click="deconnecter">{{ sortie ? "Déconnexion…" : "Se déconnecter" }}</button>
    </header>

    <p v-if="route.query.bienvenue" class="form-alert form-alert--success" role="status">Votre compte est créé. Bienvenue chez Locavia !</p>

    <div v-if="auth.user && !auth.user.email_verifie" class="compte__notice" role="status">
      <div>
        <strong>Confirmez votre adresse e-mail.</strong>
        <p>Nous avons envoyé un lien à {{ auth.user.email }}. Une fois confirmée, vos réservations faites sans compte apparaîtront ici.</p>
      </div>
      <button type="button" class="btn btn-ghost" :disabled="renvoi.envoi.value" @click="renvoyer">{{ renvoi.envoi.value ? "Envoi…" : "Renvoyer le lien" }}</button>
      <p v-if="renvoi.succes.value || renvoi.erreur.value" class="compte__notice-msg">{{ renvoi.succes.value || renvoi.erreur.value }}</p>
    </div>

    <div class="compte__grid">
      <!-- Réservations : résumé, le détail est sur /compte/reservations -->
      <section class="card card--wide" aria-labelledby="resa-title">
        <div class="resume__head">
          <h2 id="resa-title" class="card__title">Mes réservations</h2>
          <ul v-if="resume" class="resume__chiffres">
            <li v-for="o in ONGLETS_RESUME" :key="o.cle">
              <router-link :to="{ name: 'MesReservations', query: o.cle === 'a_venir' ? {} : { onglet: o.cle } }">
                <strong>{{ resume.compteurs[o.cle] }}</strong> {{ o.libelle }}
              </router-link>
            </li>
          </ul>
        </div>
        <div v-if="!resume" class="resume__squelette" aria-label="Chargement des réservations"><span></span><span></span></div>
        <ul v-else-if="resume.data.length" class="resume__liste">
          <li v-for="r in resume.data" :key="r.reference"><CarteReservation :r="r" /></li>
        </ul>
        <p v-else class="card__text">{{ resume.compteurs.passees ? "Aucune location prévue. Envie de reprendre la route ?" : "Aucune réservation pour l'instant : votre première location vous attend." }}</p>
        <div class="card__actions">
          <router-link :to="{ name: 'MesReservations' }" class="btn btn-primary">Toutes mes réservations <span class="btn-arrow" aria-hidden="true">→</span></router-link>
          <router-link :to="{ name: 'PageVehicules' }" class="btn btn-ghost">Trouver une voiture</router-link>
        </div>
      </section>

      <!-- Profil -->
      <section class="card" aria-labelledby="profil-title">
        <h2 id="profil-title" class="card__title">Informations du conducteur</h2>
        <p class="card__text">Pré-remplies à chaque réservation.</p>
        <p v-if="profil.succes.value" class="form-alert form-alert--success" role="status">{{ profil.succes.value }}</p>
        <p v-if="profil.erreur.value" class="form-alert form-alert--error" role="alert">{{ profil.erreur.value }}</p>
        <form class="form" novalidate @submit.prevent="enregistrerProfil">
          <div class="form-row">
            <Champ v-model="infos.prenom" libelle="Prénom" autocomplete="given-name" :erreur="profil.erreurs.prenom" />
            <Champ v-model="infos.nom" libelle="Nom" autocomplete="family-name" :erreur="profil.erreurs.nom" />
          </div>
          <label class="form-field">
            <span>Adresse e-mail</span>
            <input :value="auth.user?.email" type="email" disabled />
          </label>
          <Champ v-model="infos.telephone" libelle="Téléphone" type="tel" autocomplete="tel" :erreur="profil.erreurs.telephone" />
          <div class="form-row">
            <Champ v-model="infos.date_naissance" libelle="Date de naissance" type="date" autocomplete="bday" :erreur="profil.erreurs.date_naissance" />
            <Champ v-model="infos.permis_obtenu_le" libelle="Permis obtenu le" type="date" :erreur="profil.erreurs.permis_obtenu_le" />
          </div>
          <Champ v-model="infos.permis_numero" libelle="Numéro de permis" :erreur="profil.erreurs.permis_numero" />
          <label class="form-field">
            <span>Devise d'affichage</span>
            <select v-model="infos.devise">
              <option value="XOF">Franc CFA (FCFA)</option>
              <option value="EUR">Euro (€)</option>
            </select>
          </label>
          <button type="submit" class="btn btn-primary form-submit" :disabled="profil.envoi.value">{{ profil.envoi.value ? "Enregistrement…" : "Enregistrer" }}</button>
        </form>
      </section>

      <!-- Sécurité -->
      <section class="card" aria-labelledby="securite-title">
        <h2 id="securite-title" class="card__title">Mot de passe</h2>
        <p class="card__text">Changer de mot de passe déconnecte vos autres appareils.</p>
        <p v-if="securite.succes.value" class="form-alert form-alert--success" role="status">{{ securite.succes.value }}</p>
        <p v-if="securite.erreur.value" class="form-alert form-alert--error" role="alert">{{ securite.erreur.value }}</p>
        <form class="form" novalidate @submit.prevent="changerMotDePasse">
          <ChampMotDePasse v-model="mdp.mot_de_passe_actuel" libelle="Mot de passe actuel" :erreur="securite.erreurs.mot_de_passe_actuel" />
          <ChampMotDePasse v-model="mdp.password" libelle="Nouveau mot de passe" autocomplete="new-password" :erreur="securite.erreurs.password" force />
          <ChampMotDePasse v-model="mdp.password_confirmation" libelle="Confirmer" autocomplete="new-password" :erreur="mdp.password_confirmation && mdp.password_confirmation !== mdp.password ? 'Les deux mots de passe ne correspondent pas.' : ''" />
          <button type="submit" class="btn btn-ghost form-submit" :disabled="securite.envoi.value">{{ securite.envoi.value ? "Modification…" : "Changer le mot de passe" }}</button>
        </form>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, defineComponent, h, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { compte } from "../../api/reservations";
import CarteReservation from "../../components/compte/CarteReservation.vue";
import ChampMotDePasse from "../../components/compte/ChampMotDePasse.vue";
import { useFormulaire } from "../../composables/useFormulaire";
import { useAuthStore } from "../../stores/auth";
import { changerDevise } from "../../utils/format";

// Champ texte simple avec son erreur
const Champ = defineComponent({
  props: { modelValue: { type: String, default: "" }, libelle: String, type: { type: String, default: "text" }, autocomplete: String, erreur: String },
  emits: ["update:modelValue"],
  setup(props, { emit }) {
    return () => h("label", { class: ["form-field", { "has-error": props.erreur }] }, [
      h("span", props.libelle),
      h("input", {
        value: props.modelValue, type: props.type, autocomplete: props.autocomplete, "aria-invalid": Boolean(props.erreur),
        onInput: (e) => emit("update:modelValue", e.target.value),
      }),
      props.erreur ? h("span", { class: "form-field__error", role: "alert" }, props.erreur) : null,
    ]);
  },
});

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const profil = useFormulaire();
const securite = useFormulaire();
const renvoi = useFormulaire();
const sortie = ref(false);

const u = auth.user || {};
const infos = reactive({
  prenom: u.prenom || "", nom: u.nom || "", telephone: u.telephone || "",
  date_naissance: u.date_naissance || "", permis_numero: u.permis_numero || "", permis_obtenu_le: u.permis_obtenu_le || "", devise: u.devise || "XOF",
});
// Résumé des réservations : les 3 prochaines et les compteurs par onglet.
const ONGLETS_RESUME = [{ cle: "a_venir", libelle: "à venir" }, { cle: "passees", libelle: "passées" }, { cle: "annulees", libelle: "annulées" }];
const resume = ref(null);
compte.reservations("a_venir", 1, 3)
  .then((r) => { resume.value = r; })
  .catch(() => { resume.value = { data: [], compteurs: { a_venir: 0, passees: 0, annulees: 0 } }; });

const mdp = reactive({ mot_de_passe_actuel: "", password: "", password_confirmation: "" });

const membreDepuis = computed(() => (auth.user?.membre_depuis
  ? new Date(auth.user.membre_depuis).toLocaleDateString("fr-FR", { month: "long", year: "numeric" })
  : ""));

function enregistrerProfil() {
  const donnees = Object.fromEntries(Object.entries(infos).map(([k, v]) => [k, v === "" ? null : v]));
  profil.soumettre(() => auth.majProfil(donnees)).then((ok) => { if (ok) changerDevise(donnees.devise); });
}

async function changerMotDePasse() {
  if (mdp.password !== mdp.password_confirmation) return;
  const ok = await securite.soumettre(() => auth.majMotDePasse({ ...mdp }));
  if (ok) Object.assign(mdp, { mot_de_passe_actuel: "", password: "", password_confirmation: "" });
}

function renvoyer() {
  renvoi.soumettre(() => auth.renvoyerConfirmation());
}

async function deconnecter() {
  sortie.value = true;
  await auth.deconnexion().catch(() => {});
  router.replace({ name: "Accueil" });
}
</script>

<style scoped>
.compte { display: grid; gap: 2rem; width: min(100% - 2 * var(--gutter, 1.25rem), 80rem); margin: 0 auto; padding: 2rem 0 5rem; }
.compte__head { display: flex; flex-wrap: wrap; align-items: center; gap: 1.4rem; }
.compte__avatar { display: grid; width: 4.5rem; height: 4.5rem; place-items: center; border-radius: 50%; background: var(--accent); color: var(--accent-ink); font-family: var(--font-display); font-size: 1.5rem; font-weight: 800; }
.compte__title { margin-top: 0.5rem; font-family: var(--font-display); font-size: clamp(2.2rem, 5vw, 4rem); font-weight: 800; line-height: 0.95; letter-spacing: -0.045em; }
.compte__sub { margin-top: 0.4rem; color: var(--muted); }
.compte__logout { margin-left: auto; }

.compte__notice { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.5rem; border: 1px solid var(--accent); border-radius: 20px; padding: 1.2rem 1.4rem; }
.compte__notice > div { flex: 1 1 22rem; }
.compte__notice p { margin-top: 0.3rem; color: var(--muted); line-height: 1.55; }
.compte__notice-msg { flex-basis: 100%; font-weight: 600; }

.compte__grid { display: grid; gap: 1.4rem; align-items: start; }
@media (min-width: 1000px) { .compte__grid { grid-template-columns: 1fr 1fr; } }
.card { display: grid; gap: 1.1rem; border: 1px solid var(--line); border-radius: 24px; padding: clamp(1.3rem, 3vw, 2rem); background: var(--surface); }
.card--wide { grid-column: 1 / -1; justify-items: start; }
.card--wide > :not(.card__actions) { justify-self: stretch; }
.resume__head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0.8rem; }
.resume__chiffres { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.resume__chiffres a { display: inline-flex; gap: 0.35rem; align-items: baseline; padding: 0.35rem 0.8rem; border: 1px solid var(--line); border-radius: 999px; color: var(--muted); font-size: 0.88rem; transition: border-color 250ms ease; }
.resume__chiffres a:hover { border-color: var(--accent); }
.resume__chiffres strong { font-family: var(--font-display); color: var(--text); }
.resume__liste, .resume__squelette { display: grid; gap: 0.7rem; }
.resume__squelette span { height: 110px; border-radius: 20px; background: var(--surface-2); animation: resume-pulse 1.2s ease-in-out infinite alternate; }
@keyframes resume-pulse { to { opacity: 0.5; } }
@media (prefers-reduced-motion: reduce) { .resume__squelette span { animation: none; } }
.card__title { font-family: var(--font-display); font-size: 1.5rem; font-weight: 700; letter-spacing: -0.03em; }
.card__text { margin-top: -0.6rem; color: var(--muted); }
.form-field input:disabled { opacity: 0.6; cursor: not-allowed; }
.card__actions { display: flex; flex-wrap: wrap; gap: 0.7rem; }
</style>
