<template>
  <!-- Bureau : panneau latéral fixe. Mobile : barre du haut + onglets en bas de l'écran. -->
  <aside class="adm-nav" aria-label="Navigation de l'espace agence">
    <router-link to="/admin" class="adm-nav__logo" aria-label="Tableau de bord Locavia">
      Loca<span>via</span><small>Agence</small>
    </router-link>

    <nav class="adm-nav__liens">
      <router-link v-for="l in LIENS" :key="l.to" :to="l.to" class="adm-lien" :class="{ 'is-actif': actif(l) }" :aria-current="actif(l) ? 'page' : undefined">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="l.icone" /></svg>
        <span>{{ l.libelle }}</span>
      </router-link>
    </nav>

    <div class="adm-nav__bas">
      <router-link to="/" class="adm-lien adm-lien--discret">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" /></svg>
        <span>Voir le site</span>
      </router-link>
      <div class="adm-nav__profil">
        <span class="adm-nav__avatar" aria-hidden="true">{{ auth.initiales || "A" }}</span>
        <span class="adm-nav__nom">{{ auth.user?.prenom }} {{ auth.user?.nom }}</span>
        <button type="button" class="adm-icone" :aria-label="theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre'" @click="toggleTheme">
          <svg v-if="theme === 'dark'" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6" /></svg>
          <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z" /></svg>
        </button>
        <button type="button" class="adm-icone" aria-label="Se déconnecter" title="Se déconnecter" @click="$emit('deconnexion')">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10" /></svg>
        </button>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { useRoute } from "vue-router";
import { useAuthStore } from "../../stores/auth";
import { theme, toggleTheme } from "../../theme";

defineEmits(["deconnexion"]);

const LIENS = [
  { to: "/admin", libelle: "Tableau de bord", exact: true, icone: "M4 13h6V4H4v9Zm10 7h6V11h-6v9ZM4 20h6v-4H4v4Zm10-16v4h6V4h-6Z" },
  { to: "/admin/reservations", libelle: "Réservations", icone: "M7 3v3M17 3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm4 9 2 2 4-4" },
  { to: "/admin/cars", libelle: "Véhicules", icone: "M5 17h14M6 17v2M18 17v2M4 13l2-5a2 2 0 0 1 2-1h8a2 2 0 0 1 2 1l2 5v4H4v-4Zm0 0h16M7.5 14.5h.01M16.5 14.5h.01" },
  { to: "/admin/messages", libelle: "Messages", icone: "M4 6h16v10H8l-4 4V6Z" },
];

const route = useRoute();
const auth = useAuthStore();
const actif = (l) => (l.exact ? route.path === l.to : route.path.startsWith(l.to));
</script>

<style scoped>
.adm-nav { position: fixed; inset: 0 auto 0 0; z-index: 60; display: flex; flex-direction: column; gap: 1.6rem; width: var(--adm-nav, 248px); padding: 1.4rem 1rem; border-right: 1px solid var(--line); background: var(--surface); }
.adm-nav__logo { display: flex; align-items: baseline; gap: 0.1rem; padding: 0 0.6rem; font-family: var(--font-display); font-size: 1.55rem; font-weight: 800; letter-spacing: -0.03em; color: var(--text); }
.adm-nav__logo span { color: var(--accent-text); }
.adm-nav__logo small { margin-left: 0.5rem; padding: 0.15rem 0.5rem; border: 1px solid var(--line-strong); border-radius: 999px; font-family: var(--font-body); font-size: 0.62rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; color: var(--muted); }
.adm-nav__liens { display: grid; gap: 0.25rem; }
.adm-lien { position: relative; display: flex; align-items: center; gap: 0.8rem; min-height: 44px; padding: 0 0.8rem; border-radius: 12px; font-weight: 600; color: var(--muted); transition: background-color 200ms ease, color 200ms ease; }
.adm-lien svg { width: 20px; height: 20px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
.adm-lien:hover { background: var(--surface-2); color: var(--text); }
.adm-lien.is-actif { background: color-mix(in oklch, var(--accent) 16%, transparent); color: var(--text); }
.adm-lien.is-actif::before { position: absolute; inset: 10px auto 10px -1rem; width: 3px; border-radius: 0 3px 3px 0; background: var(--accent); content: ""; }
.adm-lien.is-actif svg { color: var(--accent-text); }
.adm-lien:focus-visible, .adm-icone:focus-visible { outline: 2px solid var(--accent-text); outline-offset: 2px; }
.adm-nav__bas { display: grid; gap: 0.6rem; margin-top: auto; }
.adm-nav__profil { display: flex; align-items: center; gap: 0.5rem; padding: 0.6rem; border: 1px solid var(--line); border-radius: 14px; }
.adm-nav__avatar { display: grid; width: 34px; height: 34px; flex: none; place-items: center; border-radius: 50%; background: var(--accent); font-size: 0.8rem; font-weight: 800; color: var(--accent-ink); }
.adm-nav__nom { flex: 1; min-width: 0; overflow: hidden; font-size: 0.85rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.adm-icone { display: grid; width: 34px; height: 34px; flex: none; place-items: center; border-radius: 10px; color: var(--muted); transition: background-color 200ms ease, color 200ms ease; }
.adm-icone:hover { background: var(--surface-2); color: var(--text); }
.adm-icone svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

/* Mobile : le panneau devient une barre d'onglets en bas (pouce), le profil une barre en haut. */
@media (max-width: 1023px) {
  .adm-nav { inset: auto 0 0 0; flex-direction: row; gap: 0; width: auto; height: calc(64px + env(safe-area-inset-bottom)); padding: 0 0.4rem env(safe-area-inset-bottom); border-top: 1px solid var(--line); border-right: 0; }
  .adm-nav__logo, .adm-nav__bas .adm-lien--discret, .adm-nav__nom { display: none; }
  .adm-nav__liens { display: flex; flex: 1; gap: 0; }
  .adm-lien { flex: 1; flex-direction: column; justify-content: center; gap: 0.2rem; min-height: 64px; padding: 0; border-radius: 0; font-size: 0.66rem; }
  .adm-lien:hover { background: none; }
  .adm-lien.is-actif { background: none; color: var(--accent-text); }
  .adm-lien.is-actif::before { inset: 0 30% auto; width: auto; height: 3px; border-radius: 0 0 3px 3px; }
  .adm-nav__bas { position: fixed; top: 0; right: 0; left: 0; display: flex; justify-content: space-between; align-items: center; height: 56px; padding: 0 0.8rem; border-bottom: 1px solid var(--line); background: var(--surface); }
  .adm-nav__bas::before { font-family: var(--font-display); font-size: 1.25rem; font-weight: 800; letter-spacing: -0.03em; content: "Locavia"; }
  .adm-nav__profil { padding: 0; border: 0; }
  .adm-nav__avatar { width: 30px; height: 30px; }
}
@media (prefers-reduced-motion: reduce) {
  .adm-lien, .adm-icone { transition: none; }
}
</style>

<style>
/* Zone de contenu de l'espace agence, décalée du panneau (styles globaux, utilisés par App.vue). */
.admin-main { padding: 2rem clamp(1rem, 3vw, 2.5rem) 4rem calc(var(--adm-nav, 248px) + clamp(1rem, 3vw, 2.5rem)); }
@media (max-width: 1023px) {
  .admin-main { padding: calc(56px + 1.2rem) 1rem calc(64px + 2rem + env(safe-area-inset-bottom)); }
}
</style>
