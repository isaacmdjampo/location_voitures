<template>
  <AuthShell surtitre="Nouveau mot de passe" titre="Choisissez un nouveau mot de passe.">
    <template #accroche>Un nouveau départ.</template>

    <p v-if="!lienValide" class="form-alert form-alert--error" role="alert">Ce lien est incomplet. Refaites une demande depuis « Mot de passe oublié ».</p>
    <template v-else>
      <p v-if="termine" class="form-alert form-alert--success" role="status">Mot de passe modifié. Vous pouvez maintenant vous connecter.</p>
      <p v-if="erreur || erreurs.email" class="form-alert form-alert--error" role="alert">
        {{ erreurs.email || erreur }} <router-link v-if="erreurs.email" :to="{ name: 'MotDePasseOublie', query: { email } }" class="form-link">Demander un nouveau lien</router-link>
      </p>
      <form v-if="!termine" class="form" novalidate @submit.prevent="envoyer">
        <p class="nouveau__email">Compte : <strong>{{ email }}</strong></p>
        <ChampMotDePasse v-model="form.password" libelle="Nouveau mot de passe" autocomplete="new-password" :erreur="erreurs.password" force />
        <ChampMotDePasse v-model="form.password_confirmation" libelle="Confirmer" autocomplete="new-password" :erreur="confirmationErreur" />
        <button type="submit" class="btn btn-primary form-submit" :disabled="envoi">{{ envoi ? "Enregistrement…" : "Enregistrer" }}</button>
      </form>
      <router-link v-else :to="{ name: 'Connexion' }" class="btn btn-primary form-submit">Se connecter</router-link>
    </template>
  </AuthShell>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import AuthShell from "../../components/compte/AuthShell.vue";
import ChampMotDePasse from "../../components/compte/ChampMotDePasse.vue";
import { useFormulaire } from "../../composables/useFormulaire";
import { useAuthStore } from "../../stores/auth";

const route = useRoute();
const auth = useAuthStore();
const { envoi, erreurs, erreur, soumettre } = useFormulaire();
const token = typeof route.query.token === "string" ? route.query.token : "";
const email = typeof route.query.email === "string" ? route.query.email : "";
const lienValide = Boolean(token && email);
const form = reactive({ password: "", password_confirmation: "" });
const termine = ref(false);
const confirmationErreur = computed(() => (form.password_confirmation && form.password_confirmation !== form.password ? "Les deux mots de passe ne correspondent pas." : ""));

async function envoyer() {
  if (confirmationErreur.value) return;
  const ok = await soumettre(() => auth.reinitialiser({ token, email, ...form }));
  if (ok) termine.value = true;
}
</script>

<style scoped>
.nouveau__email { color: var(--muted); }
.nouveau__email strong { color: var(--text); }
</style>
