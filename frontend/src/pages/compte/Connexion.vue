<template>
  <AuthShell surtitre="Connexion" titre="Bon retour parmi nous.">
    <template #accroche>Vos trajets,<br />au même endroit.</template>
    <template #intro>Retrouvez vos réservations, vos factures et vos informations de conducteur.</template>

    <p v-if="route.query.motif === 'session'" class="form-alert form-alert--error">Connectez-vous pour accéder à cette page.</p>
    <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

    <form class="form" novalidate @submit.prevent="envoyer">
      <label class="form-field" :class="{ 'has-error': erreurs.email }">
        <span>Adresse e-mail</span>
        <input v-model.trim="form.email" type="email" autocomplete="email" inputmode="email" required :aria-invalid="Boolean(erreurs.email)" />
        <span v-if="erreurs.email" class="form-field__error" role="alert">{{ erreurs.email }}</span>
      </label>
      <ChampMotDePasse v-model="form.password" :erreur="erreurs.password" />
      <div class="connexion__options">
        <label class="form-check"><input v-model="form.se_souvenir" type="checkbox" /> Rester connecté</label>
        <router-link :to="{ name: 'MotDePasseOublie', query: form.email ? { email: form.email } : {} }" class="form-link">Mot de passe oublié ?</router-link>
      </div>
      <button type="submit" class="btn btn-primary form-submit" :disabled="envoi">{{ envoi ? "Connexion…" : "Se connecter" }}</button>
    </form>

    <template #pied>
      Pas encore de compte ? <router-link :to="{ name: 'Inscription', query: route.query.redirect ? { redirect: route.query.redirect } : {} }" class="form-link">Créer un compte</router-link>
      <br />Vous pouvez aussi réserver sans compte.
    </template>
  </AuthShell>
</template>

<script setup>
import { reactive } from "vue";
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
const form = reactive({ email: "", password: "", se_souvenir: true });

async function envoyer() {
  if (!form.email || !form.password) {
    erreurs.email = form.email ? "" : "Indiquez votre adresse e-mail.";
    erreurs.password = form.password ? "" : "Indiquez votre mot de passe.";
    return;
  }
  const ok = await soumettre(() => auth.connexion({ ...form }));
  if (ok) router.replace(redirectionSure(route.query.redirect, auth.estAdmin ? "/admin" : "/compte"));
}
</script>

<style scoped>
.connexion__options { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.8rem; font-size: 0.9rem; }
</style>
