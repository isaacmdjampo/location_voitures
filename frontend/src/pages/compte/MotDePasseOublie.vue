<template>
  <AuthShell surtitre="Mot de passe oublié" titre="Pas de panique.">
    <template #accroche>On vous remet<br />sur la route.</template>
    <template #intro>Indiquez votre adresse e-mail : nous vous envoyons un lien pour choisir un nouveau mot de passe.</template>

    <p v-if="succes" class="form-alert form-alert--success" role="status">{{ succes }} Pensez à regarder dans vos courriers indésirables.</p>
    <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

    <form v-if="!succes" class="form" novalidate @submit.prevent="envoyer">
      <label class="form-field" :class="{ 'has-error': erreurs.email }">
        <span>Adresse e-mail</span>
        <input v-model.trim="email" type="email" autocomplete="email" inputmode="email" required :aria-invalid="Boolean(erreurs.email)" />
        <span v-if="erreurs.email" class="form-field__error" role="alert">{{ erreurs.email }}</span>
      </label>
      <button type="submit" class="btn btn-primary form-submit" :disabled="envoi">{{ envoi ? "Envoi…" : "Recevoir le lien" }}</button>
    </form>

    <template #pied><router-link :to="{ name: 'Connexion' }" class="form-link">← Retour à la connexion</router-link></template>
  </AuthShell>
</template>

<script setup>
import { ref } from "vue";
import { useRoute } from "vue-router";
import AuthShell from "../../components/compte/AuthShell.vue";
import { useFormulaire } from "../../composables/useFormulaire";
import { useAuthStore } from "../../stores/auth";

const route = useRoute();
const auth = useAuthStore();
const { envoi, erreurs, erreur, succes, soumettre } = useFormulaire();
const email = ref(typeof route.query.email === "string" ? route.query.email : "");

function envoyer() {
  if (!email.value) { erreurs.email = "Indiquez votre adresse e-mail."; return; }
  soumettre(() => auth.motDePasseOublie(email.value));
}
</script>
