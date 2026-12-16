// Envoi d'un formulaire : état « en cours », erreurs par champ (validation Laravel) et message global.
import { reactive, ref } from "vue";

export function useFormulaire() {
  const envoi = ref(false);
  const erreurs = reactive({});
  const erreur = ref("");
  const succes = ref("");

  function reinitialiser() {
    Object.keys(erreurs).forEach((k) => delete erreurs[k]);
    erreur.value = "";
    succes.value = "";
  }

  /** Exécute `action` ; renvoie son résultat, ou null en cas d'erreur (déjà affichée). */
  async function soumettre(action) {
    if (envoi.value) return null;
    reinitialiser();
    envoi.value = true;
    try {
      const resultat = await action();
      if (resultat?.message) succes.value = resultat.message;
      return resultat ?? true;
    } catch (e) {
      const champs = e.champs || {};
      Object.entries(champs).forEach(([k, v]) => { erreurs[k] = Array.isArray(v) ? v[0] : v; });
      // Erreurs de champs : affichées sous chaque champ. Sinon : message global.
      erreur.value = Object.keys(champs).length ? "" : e.message;
      return null;
    } finally {
      envoi.value = false;
    }
  }

  return { envoi, erreurs, erreur, succes, soumettre, reinitialiser };
}
