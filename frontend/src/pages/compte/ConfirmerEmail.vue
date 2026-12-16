<template>
  <AuthShell surtitre="Confirmation" :titre="etat === 'ok' ? 'Adresse confirmée.' : etat === 'erreur' ? 'Lien expiré ou invalide.' : 'Confirmation…'">
    <template #accroche>Bienvenue<br />à bord.</template>
    <p v-if="etat === 'encours'" class="form-alert" role="status">Nous vérifions votre lien…</p>
    <p v-else-if="etat === 'ok'" class="form-alert form-alert--success" role="status">{{ message }}</p>
    <template v-else>
      <p class="form-alert form-alert--error" role="alert">{{ message }}</p>
      <button v-if="auth.connecte" type="button" class="btn btn-ghost" :disabled="renvoi" @click="renvoyer">{{ renvoi ? "Envoi…" : "Recevoir un nouveau lien" }}</button>
      <p v-if="infoRenvoi" class="form-alert form-alert--success">{{ infoRenvoi }}</p>
    </template>
    <router-link :to="auth.connecte ? '/compte' : { name: 'Connexion' }" class="btn btn-primary form-submit">{{ auth.connecte ? "Aller à mon espace" : "Se connecter" }}</router-link>
  </AuthShell>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import AuthShell from "../../components/compte/AuthShell.vue";
import { useAuthStore } from "../../stores/auth";

const route = useRoute();
const auth = useAuthStore();
const etat = ref("encours");
const message = ref("");
const renvoi = ref(false);
const infoRenvoi = ref("");

onMounted(async () => {
  try {
    const r = await auth.confirmerEmail(route.query.lien || "");
    message.value = r.message;
    etat.value = "ok";
  } catch (e) {
    message.value = e.statut === 403 ? "Ce lien a expiré (il est valable 60 minutes) ou a été modifié." : e.message;
    etat.value = "erreur";
  }
});

async function renvoyer() {
  renvoi.value = true;
  try { infoRenvoi.value = (await auth.renvoyerConfirmation()).message; } catch (e) { infoRenvoi.value = e.message; } finally { renvoi.value = false; }
}
</script>
