<template>
  <article class="vehicle-card" :class="{ 'is-compact': compact, 'is-unavailable': !vehicule.disponible }">
    <router-link :to="detailRoute" class="vehicle-card__media" data-cursor="Voir" :aria-label="`Voir les détails de ${vehicule.nom}`">
      <img v-if="vehicule.photo" :src="vehicule.photo" :alt="vehicule.nom" loading="lazy" decoding="async" />
      <span class="vehicle-card__badge"><i aria-hidden="true"></i>{{ vehicule.disponible ? (periode ? "Libre à vos dates" : "Disponible") : "Indisponible" }}</span>
      <span v-if="vehicule.nb_avis" class="vehicle-card__rating" :aria-label="`Note ${vehicule.note_moyenne} sur 5, ${vehicule.nb_avis} avis`">★ {{ vehicule.note_moyenne }}<small>({{ vehicule.nb_avis }})</small></span>
    </router-link>

    <div class="vehicle-card__body">
      <div class="vehicle-card__head">
        <div>
          <p class="vehicle-card__brand">{{ vehicule.categorie?.nom }} · {{ vehicule.annee }}</p>
          <h3><router-link :to="detailRoute">{{ vehicule.nom }}</router-link></h3>
        </div>
        <p class="vehicle-card__price"><strong>{{ montant(vehicule.prix_jour) }}</strong><span>{{ symbole() }} / jour</span></p>
      </div>

      <dl class="vehicle-card__specs">
        <div><dt>Places</dt><dd>{{ vehicule.places }}</dd></div>
        <div><dt>Boîte</dt><dd>{{ libelle(vehicule.transmission) }}</dd></div>
        <div><dt>Énergie</dt><dd>{{ libelle(vehicule.carburant) }}</dd></div>
        <div><dt>Agence</dt><dd>{{ vehicule.agence?.commune || "—" }}</dd></div>
      </dl>

      <ul v-if="equipements.length" class="vehicle-card__options">
        <li v-for="option in equipements.slice(0, 3)" :key="option">{{ option }}</li>
        <li v-if="equipements.length > 3">+{{ equipements.length - 3 }}</li>
        <li v-if="vehicule.chauffeur_disponible" class="is-accent">Avec chauffeur possible</li>
      </ul>

      <div class="vehicle-card__actions">
        <button type="button" class="btn btn-primary" :disabled="!vehicule.disponible" :aria-label="`Réserver ${vehicule.nom} pour une date future`" @click="$emit('reserve', vehicule)">Réserver</button>
        <button type="button" class="btn btn-ghost" :disabled="!vehicule.disponible" :aria-label="`Louer ${vehicule.nom} dès aujourd'hui`" @click="$emit('rent', vehicule)">Louer aujourd'hui</button>
      </div>
    </div>
  </article>
</template>

<script>
import { libelle, montant, symbole } from "../utils/format";

export default {
  name: "VehicleCard",
  props: {
    vehicule: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    /** Vrai quand le catalogue est filtré sur des dates : le badge l'indique. */
    periode: { type: Boolean, default: false },
  },
  emits: ["reserve", "rent"],
  computed: {
    detailRoute() {
      return { name: "DetailVehicule", params: { id: this.vehicule.slug }, query: this.$route.query };
    },
    equipements() {
      return Array.isArray(this.vehicule.equipements) ? this.vehicule.equipements.map((e) => (typeof e === "string" ? e : e.nom)) : [];
    },
  },
  methods: { libelle, montant, symbole },
};
</script>

<style scoped>
.vehicle-card {
  display: flex;
  width: 100%;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--line, rgb(255 255 255 / 10%));
  border-radius: 24px;
  background: var(--surface, #151a22);
  color: var(--text, #f5f1ea);
  transition: border-color 400ms ease, transform 600ms var(--ease-out, ease);
}

.vehicle-card:hover, .vehicle-card:focus-within { border-color: var(--line-strong, rgb(255 255 255 / 20%)); }

.vehicle-card__media { position: relative; display: block; overflow: hidden; aspect-ratio: 16 / 11; background: var(--surface-2, #1b212b); }

.vehicle-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: saturate(0.85) brightness(0.92);
  transition: transform 1100ms var(--ease-out, ease), filter 600ms ease;
}

.vehicle-card:hover .vehicle-card__media img { transform: scale(1.07); filter: saturate(1.05) brightness(1); }

.vehicle-card__badge {
  position: absolute;
  top: 14px;
  left: 14px;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  border-radius: 999px;
  padding: 0.4rem 0.8rem;
  background: var(--glass);
  color: var(--text, #f5f1ea);
  font-size: 0.72rem;
  font-weight: 700;
  -webkit-backdrop-filter: blur(10px);
  backdrop-filter: blur(10px);
}

.vehicle-card__badge i { width: 7px; height: 7px; border-radius: 50%; background: var(--accent, #f2b84b); box-shadow: 0 0 10px var(--accent, #f2b84b); }
.is-unavailable .vehicle-card__badge i { background: var(--muted, #aab); box-shadow: none; }

.vehicle-card__body { display: flex; flex: 1; flex-direction: column; gap: 1.1rem; padding: 1.3rem 1.3rem 1.4rem; }
.vehicle-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.vehicle-card__brand { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted, #aab); }
.vehicle-card h3 { margin-top: 0.3rem; font-family: var(--font-display, sans-serif); font-size: 1.45rem; font-weight: 700; letter-spacing: -0.03em; }
.vehicle-card h3 a:hover { color: var(--accent, #f2b84b); }
.vehicle-card__price { flex-shrink: 0; text-align: right; }
.vehicle-card__price strong { display: block; white-space: nowrap; font-family: var(--font-display, sans-serif); font-size: 1.45rem; letter-spacing: -0.03em; color: var(--accent, #f2b84b); }
.vehicle-card__price span { font-size: 0.75rem; color: var(--muted, #aab); }

.vehicle-card__specs {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.5rem;
  border-block: 1px solid var(--line, rgb(255 255 255 / 10%));
  padding: 0.9rem 0;
}

.vehicle-card__specs dt { font-size: 0.62rem; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted, #aab); }
.vehicle-card__specs dd { margin-top: 0.2rem; overflow: hidden; font-size: 0.85rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }

.vehicle-card__options { display: flex; flex-wrap: wrap; gap: 0.4rem; }
.vehicle-card__options li.is-accent { border-color: var(--accent); color: var(--accent-text); }
.vehicle-card__rating { position: absolute; top: 14px; right: 14px; border-radius: 999px; padding: 0.4rem 0.7rem; background: var(--glass); color: var(--text); font-size: 0.75rem; font-weight: 800; -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); }
.vehicle-card__rating small { margin-left: 0.2rem; font-weight: 600; color: var(--muted); }
.vehicle-card__actions .btn:disabled { cursor: not-allowed; opacity: 0.45; }
.vehicle-card__options li { border: 1px solid var(--line, rgb(255 255 255 / 10%)); border-radius: 999px; padding: 0.25rem 0.7rem; font-size: 0.72rem; font-weight: 600; color: var(--muted, #aab); }

.vehicle-card__actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; margin-top: auto; }
.vehicle-card__actions .btn { min-height: 46px; padding: 0 1rem; }

@media (prefers-reduced-motion: reduce) {
  .vehicle-card__media img { transition: none; }
  .vehicle-card:hover .vehicle-card__media img { transform: none; }
}
</style>
