<template>
  <AuthShell surtitre="Créer un compte" titre="Partez plus vite, à chaque fois.">
    <template #accroche>Un compte,<br />et c'est parti.</template>
    <template #intro>Vos informations sont pré-remplies à chaque réservation, et vous suivez tout depuis votre espace.</template>

    <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

    <form class="form" novalidate @submit.prevent="envoyer">
      <div class="form-row">
        <label class="form-field" :class="{ 'has-error': erreurs.prenom }">
          <span>Prénom</span>
          <input v-model.trim="form.prenom" autocomplete="given-name" required :aria-invalid="Boolean(erreurs.prenom)" />
          <span v-if="erreurs.prenom" class="form-field__error" role="alert">{{ erreurs.prenom }}</span>
        </label>
        <label class="form-field" :class="{ 'has-error': erreurs.nom }">
          <span>Nom</span>
          <input v-model.trim="form.nom" autocomplete="family-name" required :aria-invalid="Boolean(erreurs.nom)" />
          <span v-if="erreurs.nom" class="form-field__error" role="alert">{{ erreurs.nom }}</span>
        </label>
      </div>
      <label class="form-field" :class="{ 'has-error': erreurs.email }">
        <span>Adresse e-mail</span>
        <input v-model.trim="form.email" type="email" autocomplete="email" inputmode="email" required :aria-invalid="Boolean(erreurs.email)" />
        <span v-if="erreurs.email" class="form-field__error" role="alert">{{ erreurs.email }}</span>
      </label>
      <label class="form-field" :class="{ 'has-error': erreurs.telephone }">
        <span>Téléphone (WhatsApp de préférence)</span>
        <input v-model.trim="form.telephone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+225 07 00 00 00 00" required :aria-invalid="Boolean(erreurs.telephone)" />
        <span v-if="erreurs.telephone" class="form-field__error" role="alert">{{ erreurs.telephone }}</span>
      </label>
      <ChampMotDePasse v-model="form.password" autocomplete="new-password" :erreur="erreurs.password" force />
      <ChampMotDePasse v-model="form.password_confirmation" libelle="Confirmer le mot de passe" autocomplete="new-password" :erreur="confirmationErreur" />
      <label class="form-check">
        <input v-model="form.accepte_cgu" type="checkbox" required />
        <span>J'accepte les <router-link to="/conditions" class="form-link">conditions générales</router-link> et la politique de confidentialité.</span>
      </label>
      <span v-if="erreurs.accepte_cgu" class="form-field__error" role="alert">{{ erreurs.accepte_cgu }}</span>
      <button type="submit" class="btn btn-primary form-submit" :disabled="envoi">{{ envoi ? "Création…" : "Créer mon compte" }}</button>
    </form>

    <template #pied>Déjà client ? <router-link :to="{ name: 'Connexion', query: route.query.redirect ? { redirect: route.query.redirect } : {} }" class="form-link">Se connecter</router-link></template>
  </AuthShell>
</template>

<script setup>
import { computed, reactive } from "vue";
import { useRoute, useRouter } from "vue-router";
import AuthShell from "../../components/compte/AuthShell.vue";
import ChampMotDePasse from "../../components/compte/ChampMotDePasse.vue";
import { useFormulaire } from "../../composables/useFormulaire";
import { useAuthStore } from "../../stores/auth";
import { redirectionSure } from "../../router/redirection";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { envoi, erreurs, erreur, soumettre } = useFormulaire();
const form = reactive({ prenom: "", nom: "", email: "", telephone: "", password: "", password_confirmation: "", accepte_cgu: false });

const confirmationErreur = computed(() => (form.password_confirmation && form.password_confirmation !== form.password ? "Les deux mots de passe ne correspondent pas." : ""));

async function envoyer() {
  if (confirmationErreur.value) return;
  const ok = await soumettre(() => auth.inscription({ ...form }));
  if (ok) router.replace({ path: redirectionSure(route.query.redirect, "/compte"), query: { bienvenue: "1" } });
}
</script>
