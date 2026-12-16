<template>
  <section class="lost">
    <p class="eyebrow">Erreur 404</p>
    <h1 class="lost__title" data-split-now>Cette route<br />ne mène <em class="font-serif-accent">nulle part.</em></h1>
    <p class="lost__text">La page <code>{{ $route.fullPath }}</code> n'existe pas ou a été déplacée. Reprenons la bonne direction.</p>
    <div class="lost__actions">
      <router-link :to="{ name: 'PageVehicules' }" class="btn btn-primary" data-magnetic>Voir la flotte <span class="btn-arrow" aria-hidden="true">→</span></router-link>
      <router-link :to="{ name: 'Accueil' }" class="btn btn-ghost">Retour à l'accueil</router-link>
    </div>
  </section>
</template>

<script setup>
// Page affichée pour toute adresse inconnue (route « attrape-tout » du routeur).
</script>

<style scoped>
.lost { display: grid; min-height: 70vh; align-content: center; width: min(100% - 2 * var(--gutter, 1.25rem), 60rem); margin: 0 auto; padding: 4rem 0; }
.lost__title { margin-top: 1.2rem; font-family: var(--font-display); font-size: clamp(2.8rem, 9vw, 7rem); font-weight: 800; line-height: 0.92; letter-spacing: -0.05em; }
.lost__title em { color: var(--accent-text); }
.lost__text { max-width: 34rem; margin-top: 1.5rem; line-height: 1.7; color: var(--muted); }
.lost__text code { overflow-wrap: anywhere; color: var(--text); }
.lost__actions { display: flex; flex-wrap: wrap; gap: 0.8rem; margin-top: 2rem; }
</style>
