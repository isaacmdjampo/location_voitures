<template>
  <div class="app-shell flex min-h-screen flex-col" :class="isPublicTheme ? 'site-theme' : 'bg-brand-50 text-brand-900'">
    <template v-if="!isAdmin">
      <SitePreloader />
      <CustomCursor />
      <div class="site-grain" aria-hidden="true"></div>
      <div class="site-scroll-progress" aria-hidden="true"><span ref="progressBar"></span></div>
    </template>
    <div ref="curtain" class="page-curtain" aria-hidden="true"><span>Loca<i class="font-serif-accent">via</i></span></div>

    <!-- Header public : transparent, se cache en descendant et revient en remontant -->
    <header v-if="!isAdmin" class="site-header" :class="{ 'is-hidden': headerHidden && !menuOpen, 'is-solid': headerSolid || menuOpen }">
      <nav class="site-header__inner" aria-label="Navigation principale">
        <router-link to="/" class="site-logo" aria-label="Locavia, retour à l'accueil">Loca<span>via</span></router-link>
        <ul class="site-header__links">
          <li v-for="link in links" :key="link.to">
            <router-link :to="link.to" class="roll-link"><span>{{ link.label }}</span><span aria-hidden="true">{{ link.label }}</span></router-link>
          </li>
        </ul>
        <div class="site-header__actions">
          <button type="button" class="theme-toggle" :aria-label="theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre'" :title="theme === 'dark' ? 'Mode clair' : 'Mode sombre'" @click="toggleTheme">
            <svg v-if="theme === 'dark'" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2" /><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6" /></svg>
            <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 14.6A8.5 8.5 0 0 1 9.4 3.8a8.5 8.5 0 1 0 10.8 10.8Z" /></svg>
          </button>
          <button type="button" class="pref-toggle" :aria-label="devise === 'EUR' ? 'Prix affichés en euros. Afficher en francs CFA' : 'Prix affichés en francs CFA. Afficher en euros'" :title="devise === 'EUR' ? 'Prix indicatifs en euros (1 € = 655,957 FCFA). Paiement en FCFA.' : 'Afficher les prix en euros'" @click="changerDevise(devise === 'EUR' ? 'XOF' : 'EUR')">
            <Transition name="pref-swap" mode="out-in"><span :key="devise" :class="{ 'is-symbol': devise === 'EUR' }">{{ devise === "EUR" ? "€" : "FCFA" }}</span></Transition>
          </button>
          <router-link :to="auth.connecte ? (auth.estAdmin ? '/admin' : '/compte') : { name: 'Connexion' }" class="account-link" :class="{ 'is-in': auth.connecte }" :aria-label="auth.connecte ? `Mon espace (${auth.user.prenom})` : 'Se connecter'" :title="auth.connecte ? 'Mon espace' : 'Se connecter'">
            <span v-if="auth.connecte" aria-hidden="true">{{ auth.initiales }}</span>
            <svg v-else viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8.5" r="3.8" /><path d="M4.5 20.5c1.2-3.8 4.1-5.6 7.5-5.6s6.3 1.8 7.5 5.6" /></svg>
          </router-link>
          <router-link ref="headerCta" to="/vehicules" class="btn btn-primary site-header__cta">Réserver <span class="btn-arrow" aria-hidden="true">→</span></router-link>
          <button type="button" class="site-burger" :class="{ 'is-open': menuOpen }" :aria-expanded="menuOpen" aria-controls="site-menu" @click="toggleMenu">
            <span></span><span></span><b class="sr-only">{{ menuOpen ? "Fermer le menu" : "Ouvrir le menu" }}</b>
          </button>
        </div>
      </nav>
    </header>

    <!-- Menu plein écran (mobile et tablette) -->
    <div v-if="!isAdmin" id="site-menu" ref="menu" class="site-menu" :class="{ 'is-open': menuOpen }" :aria-hidden="!menuOpen" :inert="!menuOpen">
      <ul>
        <li v-for="(link, index) in links" :key="link.to" class="site-menu__item">
          <router-link :to="link.to" @click="closeMenu"><small>0{{ index + 1 }}</small><span>{{ link.label }}</span></router-link>
        </li>
      </ul>
      <div class="site-menu__foot site-menu__item">
        <router-link :to="auth.connecte ? '/compte' : { name: 'Connexion' }" @click="closeMenu">{{ auth.connecte ? "Mon espace" : "Se connecter / Créer un compte" }}</router-link>
        <a href="tel:+2250123456789">+225 01 23 45 67 89</a>
        <a href="mailto:info@locationvoitures.ci">info@locationvoitures.ci</a>
      </div>
    </div>

    <header v-else class="relative z-50 border-b border-blue-800 bg-brand-900 text-white shadow-lg shadow-blue-200">
      <nav class="mx-auto flex min-h-20 w-full max-w-7xl flex-wrap items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navigation administration">
        <router-link to="/admin" class="flex items-center gap-3 text-xl font-black"><span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-brand-700">L</span><span>Locavia <span class="text-blue-200">Admin</span></span></router-link>
        <div class="flex items-center gap-1 text-sm font-bold text-blue-100 sm:gap-3"><router-link to="/admin" class="rounded-lg px-3 py-2 hover:bg-brand-800">Dashboard</router-link><router-link to="/admin/cars" class="rounded-lg px-3 py-2 hover:bg-brand-800">Véhicules</router-link><router-link to="/admin/requests" class="rounded-lg px-3 py-2 hover:bg-brand-800">Demandes</router-link><router-link to="/admin/messages" class="rounded-lg px-3 py-2 hover:bg-brand-800">Messages</router-link><router-link to="/" class="rounded-lg border border-blue-300 px-3 py-2 text-white hover:bg-brand-800">Voir le site</router-link><button class="rounded-lg border border-blue-300 px-3 py-2 text-white hover:bg-brand-800" @click="logout">Déconnexion</button></div>
      </nav>
    </header>

    <main ref="main" class="flex-1" :class="mainPadding">
      <router-view v-slot="{ Component, route }">
        <Transition mode="out-in" :css="false" @leave="onLeave" @enter="onEnter">
          <component :is="Component" :key="route.path" />
        </Transition>
      </router-view>
    </main>

    <footer v-if="!isAdmin" ref="footer" class="site-footer">
      <div class="site-footer__cta">
        <p class="eyebrow">Une question avant de partir ?</p>
        <router-link to="/contact" class="site-footer__big-link" data-cursor="Écrire">
          Parlons <span class="font-serif-accent">de votre trajet</span> <span class="btn-arrow" aria-hidden="true">↗</span>
        </router-link>
      </div>

      <div class="site-footer__grid">
        <div>
          <h2>Explorer</h2>
          <ul><li v-for="link in [...links, { to: '/ma-reservation', label: 'Ma réservation' }]" :key="link.to"><router-link :to="link.to" class="roll-link"><span>{{ link.label }}</span><span aria-hidden="true">{{ link.label }}</span></router-link></li></ul>
        </div>
        <div>
          <h2>Nous trouver</h2>
          <p>Abidjan, Côte d'Ivoire</p>
          <a href="tel:+2250123456789" class="roll-link"><span>+225 01 23 45 67 89</span><span aria-hidden="true">+225 01 23 45 67 89</span></a>
          <a href="mailto:info@locationvoitures.ci" class="roll-link"><span>info@locationvoitures.ci</span><span aria-hidden="true">info@locationvoitures.ci</span></a>
        </div>
        <div>
          <h2>Horaires</h2>
          <p>Lun – Ven · 08:00 – 18:00</p>
          <p>Week-end · 09:00 – 16:00</p>
          <p class="site-footer__accent">Assistance routière 24/7</p>
        </div>
      </div>

      <div class="site-footer__word" aria-hidden="true">
        <span v-for="(letter, index) in footerLetters" :key="index"><span>{{ letter }}</span></span>
      </div>

      <div class="site-footer__legal">
        <span>&copy; {{ year }} Locavia. Tous droits réservés.</span>
        <router-link to="/admin/login">Espace agence</router-link>
      </div>
    </footer>

    <button v-if="!isAdmin && showBackToTop" type="button" class="site-back-to-top" aria-label="Revenir en haut de la page" @click="backToTop">↑</button>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import SitePreloader from "./components/motion/SitePreloader.vue";
import CustomCursor from "./components/motion/CustomCursor.vue";
import { theme, toggleTheme } from "./theme";
import { useAuthStore } from "./stores/auth";
import { changerDevise, devise, deviseParDefaut } from "./utils/format";
import {
  ScrollTrigger, createPageMotion, gsap, initSmoothScroll, magnetic, prefersReducedMotion,
  scrollToTop, startScroll, stopScroll, whenReady,
} from "./motion";

const route = useRoute();
const router = useRouter();

const links = [
  { to: "/", label: "Accueil" },
  { to: "/vehicules", label: "Véhicules" },
  { to: "/apropos", label: "À propos" },
  { to: "/contact", label: "Contact" },
];
const footerLetters = Array.from("LOCAVIA");
const year = new Date().getFullYear();

const main = ref(null);
const curtain = ref(null);
const menu = ref(null);
const footer = ref(null);
const progressBar = ref(null);
const headerCta = ref(null);
const headerHidden = ref(false);
const headerSolid = ref(false);
const showBackToTop = ref(false);
const menuOpen = ref(false);

const auth = useAuthStore();
auth.charger(); // vérifie la session en arrière-plan (icône du compte dans le header)
watch(() => auth.user?.devise, deviseParDefaut, { immediate: true });
const isAdmin = computed(() => route.path.startsWith("/admin") && route.name !== "AdminLogin");
const isPublicTheme = computed(() => !route.path.startsWith("/admin"));
const mainPadding = computed(() => {
  if (isAdmin.value) return "pt-6 sm:pt-8";
  return route.name === "Accueil" ? "" : "pt-28 sm:pt-32";
});

let pageCtx = null;
let shellCtx = null;
let cleanupMagnetic = () => {};
let transitionKind = "curtain";

/* ----------------------------------------------------- Animations de page */
async function initPage(el) {
  revertPage();
  if (!el || isAdmin.value) return;
  await whenReady();
  try {
    pageCtx = createPageMotion(el);
  } catch (error) {
    console.warn("Animations de page ignorées :", error);
  }
}

function revertPage() {
  try { pageCtx?.revert(); } catch { /* rien à nettoyer */ }
  pageCtx = null;
}

router.afterEach((to, from) => {
  const bothAdmin = to.path.startsWith("/admin") && from.path.startsWith("/admin");
  transitionKind = prefersReducedMotion() || bothAdmin ? "fade" : "curtain";
});

/** Appelle done() une seule fois, et au plus tard après `ms` : une transition ne peut jamais bloquer la navigation. */
function guard(done, ms) {
  let called = false;
  const finish = () => {
    if (called) return;
    called = true;
    clearTimeout(timer);
    done();
  };
  const timer = setTimeout(finish, ms);
  return finish;
}

function hideCurtain() {
  if (curtain.value) gsap.set(curtain.value, { scaleY: 0 });
}

function onLeave(el, done) {
  closeMenu();
  const finish = guard(() => { revertPage(); done(); }, 1500);
  try {
    if (transitionKind === "fade" || !curtain.value) {
      gsap.to(el, { autoAlpha: 0, duration: 0.2, onComplete: finish });
      return;
    }
    gsap.timeline({ onComplete: finish })
      .set(curtain.value, { transformOrigin: "50% 100%" })
      .to(curtain.value, { scaleY: 1, duration: 0.7, ease: "power4.inOut" })
      .to(el, { y: -80, autoAlpha: 0.4, duration: 0.7, ease: "power4.inOut" }, 0);
  } catch (error) {
    console.warn(error);
    finish();
  }
}

function onEnter(el, done) {
  scrollToTop();
  const finish = guard(() => { hideCurtain(); ScrollTrigger.refresh(); done(); }, 2000);
  try {
    if (transitionKind === "fade" || !curtain.value) {
      hideCurtain();
      gsap.fromTo(el, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.25, clearProps: "opacity,visibility", onComplete: finish });
      initPage(el);
      return;
    }
    gsap.timeline({ onComplete: finish })
      .set(curtain.value, { transformOrigin: "50% 0%" })
      .to(curtain.value, { scaleY: 0, duration: 0.8, ease: "power4.inOut", delay: 0.05 })
      .add(() => initPage(el), 0.3);
  } catch (error) {
    console.warn(error);
    initPage(el);
    finish();
  }
}

/* ------------------------------------------------------------------ Menu */
function toggleMenu() {
  if (menuOpen.value) closeMenu();
  else openMenu();
}

function openMenu() {
  menuOpen.value = true;
  stopScroll();
  if (!prefersReducedMotion() && menu.value) {
    gsap.fromTo(menu.value.querySelectorAll(".site-menu__item"), { yPercent: 60, autoAlpha: 0 }, {
      yPercent: 0, autoAlpha: 1, duration: 0.9, ease: "expo.out", stagger: 0.07, delay: 0.25,
    });
  }
}

function closeMenu() {
  if (!menuOpen.value) return;
  menuOpen.value = false;
  startScroll();
}

function onKeydown(event) {
  if (event.key === "Escape") closeMenu();
}

/* -------------------------------------------------------------- Divers */
function backToTop() {
  scrollToTop({ immediate: false });
}

async function logout() {
  await auth.deconnexion().catch(() => {});
  router.push({ name: "AdminLogin" });
}

function setupShell() {
  shellCtx?.revert();
  cleanupMagnetic();
  cleanupMagnetic = () => {};
  if (isAdmin.value) return;
  nextTick(() => {
    shellCtx = gsap.context(() => {
      // Header, barre de progression, bouton retour en haut
      ScrollTrigger.create({
        start: 0,
        end: "max",
        onUpdate(self) {
          const y = self.scroll();
          const hidden = self.direction === 1 && y > 160;
          if (hidden !== headerHidden.value) headerHidden.value = hidden;
          if ((y > 40) !== headerSolid.value) headerSolid.value = y > 40;
          if ((self.progress > 0.12) !== showBackToTop.value) showBackToTop.value = self.progress > 0.12;
          if (progressBar.value) progressBar.value.style.transform = `scaleX(${self.progress})`;
        },
      });

      // Le mot LOCAVIA géant du footer monte lettre par lettre
      if (!prefersReducedMotion() && footer.value) {
        gsap.from(footer.value.querySelectorAll(".site-footer__word > span > span"), {
          yPercent: 100,
          ease: "none",
          stagger: 0.06,
          scrollTrigger: { trigger: footer.value.querySelector(".site-footer__word"), start: "top bottom", end: "bottom bottom", scrub: 1 },
        });
      }
    });
    const ctaEl = headerCta.value?.$el;
    cleanupMagnetic = ctaEl ? magnetic(ctaEl, 0.25) : () => {};
  });
}

watch(isAdmin, setupShell);

onMounted(async () => {
  initSmoothScroll();
  window.addEventListener("keydown", onKeydown);
  window.addEventListener("load", () => ScrollTrigger.refresh(), { once: true });
  setupShell();
  await router.isReady();
  await nextTick();
  initPage(main.value?.firstElementChild);
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  revertPage();
  shellCtx?.revert();
  cleanupMagnetic();
});
</script>

<style scoped>
.site-header {
  position: fixed;
  inset: 0 0 auto;
  z-index: 150;
  transition: transform 600ms var(--ease-out), background-color 400ms ease, border-color 400ms ease;
  border-bottom: 1px solid transparent;
}

.site-header.is-hidden { transform: translateY(-100%); }

.site-header.is-solid {
  background: var(--glass);
  border-color: var(--line);
  -webkit-backdrop-filter: blur(16px) saturate(1.2);
  backdrop-filter: blur(16px) saturate(1.2);
}

.site-header__inner {
  display: flex;
  min-height: 84px;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  padding: 0 var(--gutter);
}

.site-logo {
  font-family: var(--font-display);
  font-size: 1.55rem;
  font-weight: 800;
  letter-spacing: -0.04em;
  color: var(--text);
}

.site-logo span { color: var(--accent-text); }

.site-header__links {
  display: none;
  gap: 2.4rem;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text);
}

.site-header__links .router-link-exact-active { color: var(--accent-text); }
.site-header__actions { display: flex; align-items: center; gap: 0.75rem; }
.site-header__cta { min-height: 46px; padding: 0 1.3rem; }

.theme-toggle {
  display: grid;
  width: 46px;
  height: 46px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  color: var(--text);
  transition: border-color 300ms ease, color 300ms ease, transform 400ms var(--ease-out);
}

.theme-toggle:hover { border-color: var(--accent); color: var(--accent-text); transform: rotate(-20deg); }
.theme-toggle svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.theme-toggle svg circle { fill: currentColor; stroke: none; }

/* Bouton de préférence (devise ; la langue suivra le même modèle) */
.pref-toggle {
  display: grid;
  min-width: 46px;
  height: 46px;
  padding: 0 0.55rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  color: var(--text);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  transition: border-color 300ms ease, color 300ms ease;
}
.pref-toggle:hover { border-color: var(--accent); color: var(--accent-text); }
.pref-toggle span { display: block; }
.pref-toggle .is-symbol { font-size: 1.05rem; letter-spacing: 0; }
.pref-swap-enter-active, .pref-swap-leave-active { transition: transform 220ms var(--ease-out), opacity 220ms ease; }
.pref-swap-enter-from { transform: translateY(70%); opacity: 0; }
.pref-swap-leave-to { transform: translateY(-70%); opacity: 0; }
@media (prefers-reduced-motion: reduce) { .pref-swap-enter-active, .pref-swap-leave-active { transition: none; } }

.account-link {
  display: grid;
  width: 46px;
  height: 46px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  color: var(--text);
  font-size: 0.8rem;
  font-weight: 800;
  transition: border-color 300ms ease, color 300ms ease, background 300ms ease;
}
.account-link:hover { border-color: var(--accent); color: var(--accent-text); }
.account-link.is-in { border-color: var(--accent); background: var(--accent); color: var(--accent-ink); }
.account-link svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; }

.site-burger {
  display: grid;
  width: 46px;
  height: 46px;
  place-content: center;
  gap: 6px;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
}

.site-burger span {
  display: block;
  width: 18px;
  height: 1.5px;
  background: var(--text);
  transition: transform 450ms var(--ease-out);
}

.site-burger.is-open span:first-child { transform: translateY(3.75px) rotate(45deg); }
.site-burger.is-open span:nth-child(2) { transform: translateY(-3.75px) rotate(-45deg); }

@media (min-width: 900px) {
  .site-header__links { display: flex; }
  .site-burger { display: none; }
}

@media (max-width: 480px) {
  .site-header__cta { display: none; }
  /* Logo + 4 boutons ronds doivent tenir sur un téléphone de 360 px */
  .site-header__inner { gap: 0.6rem; }
  .site-logo { font-size: 1.3rem; }
  .site-header__actions { gap: 0.4rem; }
  .theme-toggle, .account-link, .site-burger { width: 42px; height: 42px; }
  .pref-toggle { min-width: 42px; height: 42px; padding: 0 0.4rem; }
}
@media (max-width: 359px) {
  .site-logo { font-size: 1.1rem; }
  .site-header__actions { gap: 0.3rem; }
  .theme-toggle, .account-link, .site-burger { width: 36px; height: 36px; }
  .pref-toggle { min-width: 36px; height: 36px; padding: 0 0.3rem; font-size: 0.62rem; }
}

/* Menu plein écran */
.site-menu {
  position: fixed;
  inset: 0;
  z-index: 140;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 120px var(--gutter) 40px;
  background: var(--bg);
  clip-path: inset(0 0 100% 0);
  visibility: hidden;
  transition: clip-path 800ms var(--ease-in-out), visibility 0s linear 800ms;
}

.site-menu.is-open {
  clip-path: inset(0 0 0% 0);
  visibility: visible;
  transition: clip-path 800ms var(--ease-in-out), visibility 0s;
}

.site-menu ul { display: grid; gap: 0.4rem; }

.site-menu a {
  display: flex;
  align-items: baseline;
  gap: 1rem;
  font-family: var(--font-display);
  font-size: clamp(2.8rem, 12vw, 6rem);
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.04em;
  color: var(--text);
}

.site-menu a small { font-family: var(--font-body); font-size: 0.8rem; font-weight: 700; color: var(--accent-text); letter-spacing: 0.1em; }
.site-menu a.router-link-exact-active span { font-family: var(--font-serif); font-style: italic; font-weight: 400; color: var(--accent-text); }

.site-menu__foot { display: grid; gap: 0.5rem; }
.site-menu__foot a { font-family: var(--font-body); font-size: 0.95rem; color: var(--muted); }

/* Footer */
.site-footer {
  position: relative;
  overflow: hidden;
  margin-top: clamp(80px, 12vw, 160px);
  border-top: 1px solid var(--line);
  padding: clamp(56px, 8vw, 110px) var(--gutter) 28px;
  color: var(--text);
}

.site-footer__cta { display: grid; justify-items: start; }

.site-footer__big-link {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0 0.3em;
  margin-top: 1.2rem;
  font-family: var(--font-display);
  font-size: clamp(2.4rem, 7vw, 6.5rem);
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.04em;
  transition: color 400ms ease;
}

.site-footer__big-link:hover { color: var(--accent-text); }
.site-footer__big-link:hover .btn-arrow { transform: translate(6px, -6px); }

.site-footer__grid {
  display: grid;
  gap: 2.5rem;
  margin-top: clamp(56px, 7vw, 96px);
  font-size: 0.92rem;
  color: var(--muted);
}

.site-footer__grid h2 {
  margin-bottom: 1rem;
  font-family: var(--font-body);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--text);
}

.site-footer__grid ul, .site-footer__grid > div { display: grid; align-content: start; gap: 0.55rem; }
.site-footer__grid a { color: var(--muted); justify-self: start; }
.site-footer__grid a:hover { color: var(--text); }
.site-footer__accent { color: var(--accent-text); font-weight: 700; }

@media (min-width: 768px) {
  .site-footer__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

.site-footer__word {
  display: flex;
  justify-content: space-between;
  overflow: hidden;
  margin-top: clamp(48px, 6vw, 80px);
  padding-top: 0.05em;
  font-family: var(--font-display);
  font-size: clamp(2.6rem, 12.6vw, 15rem);
  font-weight: 800;
  line-height: 0.85;
  color: var(--text);
  user-select: none;
}

.site-footer__word > span { display: inline-block; padding-bottom: 0.04em; }
.site-footer__word > span > span { display: inline-block; }
.site-footer__word > span:nth-child(n + 5) { color: var(--accent-text); }

.site-footer__legal {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: 28px;
  border-top: 1px solid var(--line);
  padding-top: 20px;
  font-size: 0.78rem;
  color: var(--muted);
}

.site-footer__legal a:hover { color: var(--accent-text); }
</style>
