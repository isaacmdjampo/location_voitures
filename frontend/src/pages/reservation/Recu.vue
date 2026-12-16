<template>
  <section class="recu-page" data-motion="manual">
    <div class="recu-page__barre">
      <router-link :to="{ name: 'MaReservation', params: { reference }, query: token ? { t: token } : {} }" class="form-link">← Retour à la réservation</router-link>
      <button v-if="r && paiement" type="button" class="btn btn-primary" @click="imprimer">Imprimer ou enregistrer en PDF</button>
    </div>

    <p v-if="chargement" class="recu-page__info" aria-busy="true">Chargement du reçu…</p>
    <p v-else-if="erreur" class="form-alert form-alert--error" role="alert">{{ erreur }}</p>
    <p v-else-if="r && !paiement" class="recu-page__info">Aucun paiement n'a encore été reçu pour cette réservation.</p>

    <article v-else-if="r" class="recu" aria-label="Reçu de paiement">
      <header class="recu__head">
        <div>
          <p class="recu__logo">Loca<span>via</span></p>
          <p class="recu__societe">Location de voitures · Abidjan, Côte d'Ivoire</p>
        </div>
        <div class="recu__titre">
          <h1>Reçu de paiement</h1>
          <p>N° {{ paiement.reference }}</p>
          <p>{{ dateLongue(paiement.paye_le) }}</p>
        </div>
      </header>

      <p v-if="paiement.simulation" class="recu__demo">Document de démonstration : paiement simulé, aucun montant n'a été débité.</p>

      <div class="recu__parties">
        <div>
          <h2>Client</h2>
          <p>{{ r.conducteur.prenom }} {{ r.conducteur.nom }}</p>
          <p>{{ r.conducteur.email }}</p>
          <p>{{ r.conducteur.telephone }}</p>
        </div>
        <div>
          <h2>Réservation</h2>
          <p>Référence <strong>{{ r.reference }}</strong></p>
          <p>{{ r.vehicule?.nom }}{{ r.avec_chauffeur ? " avec chauffeur" : "" }}</p>
          <p>Du {{ dateHeure(r.debut) }} au {{ dateHeure(r.fin) }}</p>
          <p>Départ : {{ r.livraison ? `livraison, ${r.adresse_livraison}` : r.agence_depart?.nom }}</p>
          <p>Retour : {{ r.recuperation ? `récupération, ${r.adresse_recuperation}` : r.agence_retour?.nom }}</p>
        </div>
      </div>

      <table class="recu__table">
        <thead><tr><th scope="col">Désignation</th><th scope="col">Montant (FCFA)</th></tr></thead>
        <tbody>
          <tr><td>Location {{ r.nb_jours }} jour{{ r.nb_jours > 1 ? "s" : "" }} × {{ nombre(r.montants.prix_jour) }}</td><td>{{ nombre(r.montants.sous_total_location) }}</td></tr>
          <tr v-if="r.montants.remise_duree"><td>Remise selon la durée</td><td>−{{ nombre(r.montants.remise_duree) }}</td></tr>
          <tr v-for="x in r.extras" :key="x.nom"><td>{{ x.nom }}{{ x.quantite > 1 ? ` × ${x.quantite}` : "" }}</td><td>{{ nombre(x.total) }}</td></tr>
          <tr v-if="r.assurance"><td>Protection {{ r.assurance.nom }}</td><td>{{ nombre(r.montants.total_assurance) }}</td></tr>
          <tr v-if="r.montants.total_chauffeur"><td>Chauffeur</td><td>{{ nombre(r.montants.total_chauffeur) }}</td></tr>
          <tr v-if="r.montants.frais_livraison"><td>Livraison</td><td>{{ nombre(r.montants.frais_livraison) }}</td></tr>
          <tr v-if="r.montants.frais_retour"><td>{{ r.recuperation ? "Récupération" : "Retour dans une autre agence" }}</td><td>{{ nombre(r.montants.frais_retour) }}</td></tr>
          <tr v-if="r.montants.remise_promo"><td>Code promo</td><td>−{{ nombre(r.montants.remise_promo) }}</td></tr>
        </tbody>
        <tfoot>
          <tr><th scope="row">Total payé</th><td>{{ nombre(paiement.montant) }} FCFA</td></tr>
        </tfoot>
      </table>

      <div class="recu__pied">
        <p><strong>Moyen de paiement :</strong> {{ paiement.methode_libelle }}{{ paiement.telephone ? ` (${paiement.telephone})` : "" }}{{ paiement.carte ? ` (${paiement.carte})` : "" }}</p>
        <p><strong>Caution :</strong> {{ nombre(r.caution) }} FCFA, bloquée au départ et restituée au retour (non encaissée).</p>
        <p v-if="r.assurance"><strong>Franchise :</strong> {{ r.assurance.franchise ? `${nombre(r.assurance.franchise)} FCFA` : "aucune" }}.</p>
        <p class="recu__merci">Merci de votre confiance. Présentez ce reçu, votre pièce d'identité{{ r.avec_chauffeur ? "" : " et votre permis" }} au départ.</p>
      </div>
    </article>
  </section>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import { jetonMemorise, reservations } from "../../api/reservations";
import { dateHeure, dateLongue, formatNombre } from "../../utils/format";

const route = useRoute();
const reference = String(route.params.reference || "").toUpperCase();
const token = String(route.query.t || "") || jetonMemorise(reference);

const r = ref(null);
const chargement = ref(true);
const erreur = ref("");
const paiement = computed(() => r.value?.paiements?.[0] || null);
// Le reçu est un document comptable : toujours en FCFA, quelle que soit la devise d'affichage.
const nombre = (n) => formatNombre(n);
const imprimer = () => window.print();

reservations.suivre(reference, token)
  .then((d) => { r.value = d; document.title = `Reçu ${d.reference} · Locavia`; })
  .catch((e) => { erreur.value = e.statut === 404 ? "Reçu introuvable : vérifiez le lien de votre réservation." : e.message; })
  .finally(() => { chargement.value = false; });
</script>

<style scoped>
.recu-page { display: grid; gap: 1.4rem; width: min(860px, 100% - 2 * var(--gutter)); margin: 0 auto; padding: clamp(7rem, 12vw, 9rem) 0 5rem; }
.recu-page__barre { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
.recu-page__info { color: var(--muted); }

/* Le reçu reste clair et lisible, même en thème sombre : c'est un document. */
.recu { display: grid; gap: 1.6rem; padding: clamp(1.4rem, 5vw, 3rem); border-radius: 18px; background: #fff; color: #14171f; box-shadow: 0 20px 60px oklch(0 0 0 / 0.18); }
.recu__head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1.2rem; padding-bottom: 1.2rem; border-bottom: 2px solid #14171f; }
.recu__logo { font-family: var(--font-display); font-size: 1.8rem; font-weight: 800; letter-spacing: -0.04em; }
.recu__logo span { color: #b05a00; }
.recu__societe { font-size: 0.85rem; color: #5b6170; }
.recu__titre { text-align: right; }
.recu__titre h1 { font-size: 1.4rem; letter-spacing: -0.01em; }
.recu__titre p { font-size: 0.88rem; color: #5b6170; }
.recu__demo { padding: 0.6rem 0.9rem; border: 1px dashed #b05a00; border-radius: 10px; font-size: 0.85rem; color: #8a4600; }
.recu__parties { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.4rem; font-size: 0.92rem; line-height: 1.55; }
.recu__parties h2 { margin-bottom: 0.3rem; font-family: var(--font-body); font-size: 0.7rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: #5b6170; }
.recu__table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.recu__table th, .recu__table td { padding: 0.6rem 0; border-bottom: 1px solid #e3e5ea; text-align: left; }
.recu__table td:last-child, .recu__table th:last-child { text-align: right; font-variant-numeric: tabular-nums; }
.recu__table thead th { font-size: 0.7rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: #5b6170; }
.recu__table tfoot th, .recu__table tfoot td { padding-top: 0.9rem; border-bottom: 0; font-size: 1.15rem; font-weight: 800; }
.recu__pied { display: grid; gap: 0.4rem; font-size: 0.88rem; line-height: 1.55; }
.recu__merci { margin-top: 0.6rem; color: #5b6170; }

@media print {
  .recu-page { width: 100%; padding: 0; }
  .recu-page__barre { display: none; }
  .recu { box-shadow: none; padding: 0; }
}
</style>
