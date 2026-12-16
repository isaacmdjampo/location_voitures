<template>
  <AuthShell surtitre="Espace agence" titre="Pilotez votre flotte." image="https://images.unsplash.com/photo-1449965408869-eaa3f722e40d?auto=format&fit=crop&w=1400&q=75">
    <template #accroche>Flotte, réservations,<br />revenus : tout est là.</template>
    <template #intro>Accès réservé à l'équipe Locavia.</template>

    <p v-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>

    <form class="form" novalidate @submit.prevent="envoyer">
      <label class="form-field" :class="{ 'has-error': erreurs.email }">
        <span>E-mail professionnel</span>
        <input v-model.trim="form.email" type="email" autocomplete="username" inputmode="email" required :aria-invalid="Boolean(erreurs.email)" />
        <span v-if="erreurs.email" class="form-field__error" role="alert">{{ erreurs.email }}</span>
      </label>
      <ChampMotDePasse v-model="form.password" :erreur="erreurs.password" />
      <button type="submit" class="btn btn-primary form-submit" :disabled="envoi">{{ envoi ? "Connexion…" : "Accéder au tableau de bord" }}</button>
    </form>

    <template #pied>
      <router-link :to="{ name: 'MotDePasseOublie' }" class="form-link">Mot de passe oublié ?</router-link>
      · <router-link to="/" class="form-link">Retour au site</router-link>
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
const form = reactive({ email: "", password: "" });

async function envoyer() {
  if (!form.email || !form.password) {
    erreurs.email = form.email ? "" : "Indiquez votre e-mail.";
    erreurs.password = form.password ? "" : "Indiquez votre mot de passe.";
    return;
  }
  // « espace: admin » : le serveur refuse un compte client ici
  const ok = await soumettre(() => auth.connexion({ ...form, espace: "admin", se_souvenir: false }));
  if (ok) {
    const cible = redirectionSure(route.query.redirect, "/admin");
    router.replace(cible.startsWith("/admin") ? cible : "/admin");
  }
}
</script>
