// Moteur d'animation du site public : Lenis (smooth scroll) + GSAP/ScrollTrigger/SplitText.
// Les réglages sont regroupés ici pour pouvoir ajuster le "feeling" facilement.
import { reactive, watch } from "vue";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { SplitText } from "gsap/SplitText";
import Lenis from "lenis";

gsap.registerPlugin(ScrollTrigger, SplitText);

export { gsap, ScrollTrigger, SplitText };

export const MOTION = {
  lenisLerp: 0.09, // 0.08–0.12 : plus petit = plus "glissant"
  revealEase: "expo.out",
  revealDuration: 1.15,
  lineStagger: 0.09,
  itemStagger: 0.1,
  revealDistance: 48,
  parallaxStrength: 2,
  magneticStrength: 0.35,
};

// État partagé : le préloader passe ready à true quand l'intro est terminée.
export const motionState = reactive({ ready: false });

/** Promesse résolue quand le préloader a fini (immédiate ensuite). */
export function whenReady() {
  if (motionState.ready) return Promise.resolve();
  return new Promise((resolve) => {
    const stop = watch(() => motionState.ready, (ready) => {
      if (!ready) return;
      stop();
      resolve();
    });
  });
}

export const prefersReducedMotion = () =>
  typeof window !== "undefined" && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

const finePointer = () => window.matchMedia("(pointer: fine)").matches;

/* ------------------------------------------------------------------ Lenis */
let lenis = null;
const tick = (time) => lenis?.raf(time * 1000);

export function initSmoothScroll() {
  if (lenis || prefersReducedMotion()) return lenis;
  lenis = new Lenis({ lerp: MOTION.lenisLerp, smoothWheel: true });
  lenis.on("scroll", ScrollTrigger.update);
  gsap.ticker.add(tick);
  gsap.ticker.lagSmoothing(0);
  return lenis;
}

export const getLenis = () => lenis;

export function destroySmoothScroll() {
  if (!lenis) return;
  gsap.ticker.remove(tick);
  lenis.destroy();
  lenis = null;
}

export function scrollToTop({ immediate = true } = {}) {
  if (lenis) lenis.scrollTo(0, { immediate, force: true });
  else window.scrollTo({ top: 0, behavior: immediate ? "auto" : "smooth" });
}

export function scrollTo(target, options = {}) {
  if (lenis) lenis.scrollTo(target, { offset: -80, duration: 1.4, ...options });
  else document.querySelector(target)?.scrollIntoView({ behavior: "smooth" });
}

export const stopScroll = () => lenis?.stop();
export const startScroll = () => lenis?.start();

/* ------------------------------------------------------------- Effets DOM */

/** Titre révélé ligne par ligne derrière un masque. */
export function splitReveal(el, { immediate = false, delay = 0 } = {}) {
  return SplitText.create(el, {
    type: "lines",
    mask: "lines",
    linesClass: "split-line",
    autoSplit: true,
    onSplit(self) {
      return gsap.from(self.lines, {
        yPercent: 112,
        duration: MOTION.revealDuration,
        ease: MOTION.revealEase,
        stagger: MOTION.lineStagger,
        delay: immediate ? 0.1 + delay : delay,
        scrollTrigger: immediate ? undefined : { trigger: el, start: "top 90%", once: true },
      });
    },
  });
}

/** Texte qui s'illumine mot par mot au fil du scroll. */
export function wordsLightUp(el) {
  const split = SplitText.create(el, { type: "words" });
  gsap.fromTo(split.words, { opacity: 0.14 }, {
    opacity: 1,
    stagger: 0.1,
    ease: "none",
    scrollTrigger: { trigger: el, start: "top 78%", end: "bottom 45%", scrub: true },
  });
  return split;
}

/** Garde uniquement les éléments les plus "extérieurs" pour éviter les doubles animations. */
function outermost(elements) {
  return elements.filter((el) => !elements.some((other) => other !== el && other.contains(el)));
}

function batchReveal(elements) {
  if (!elements.length) return;
  gsap.set(elements, { autoAlpha: 0, y: MOTION.revealDistance });
  ScrollTrigger.batch(elements, {
    start: "top 90%",
    once: true,
    onEnter: (batch) => gsap.to(batch, {
      autoAlpha: 1,
      y: 0,
      duration: 1,
      ease: "power3.out",
      stagger: MOTION.itemStagger,
      overwrite: true,
    }),
  });
}

function parallax(el) {
  const speed = parseFloat(el.dataset.speed) || 1;
  gsap.to(el, {
    yPercent: -100 * (speed - 1) * MOTION.parallaxStrength,
    ease: "none",
    scrollTrigger: { trigger: el.closest("section") || el, start: "top bottom", end: "bottom top", scrub: true },
  });
}

function counter(el) {
  const suffix = el.dataset.suffix || "";
  el.textContent = `0${suffix}`;
  // La cible est lue au moment où le compteur apparaît : la valeur a pu arriver de l'API entre-temps.
  ScrollTrigger.create({
    trigger: el,
    start: "top 88%",
    once: true,
    onEnter: () => {
      const target = parseFloat(el.dataset.count) || 0;
      const state = { value: 0 };
      gsap.to(state, {
        value: target,
        duration: 2,
        ease: "power2.out",
        onUpdate: () => { el.textContent = `${Math.round(state.value).toLocaleString("fr-FR")}${suffix}`; },
      });
    },
  });
}

function clipReveal(el) {
  gsap.fromTo(el, { clipPath: "inset(14% 10% 14% 10% round 28px)" }, {
    clipPath: "inset(0% 0% 0% 0% round 20px)",
    ease: "none",
    scrollTrigger: { trigger: el, start: "top 92%", end: "top 35%", scrub: 1 },
  });
}

/** Boutons/éléments magnétiques. Retourne une fonction de nettoyage. */
export function magnetic(el, strength = MOTION.magneticStrength) {
  if (!finePointer()) return () => {};
  const xTo = gsap.quickTo(el, "x", { duration: 0.7, ease: "elastic.out(1, 0.4)" });
  const yTo = gsap.quickTo(el, "y", { duration: 0.7, ease: "elastic.out(1, 0.4)" });
  const move = (event) => {
    const rect = el.getBoundingClientRect();
    xTo((event.clientX - rect.left - rect.width / 2) * strength);
    yTo((event.clientY - rect.top - rect.height / 2) * strength);
  };
  const leave = () => { xTo(0); yTo(0); };
  el.addEventListener("pointermove", move);
  el.addEventListener("pointerleave", leave);
  return () => {
    el.removeEventListener("pointermove", move);
    el.removeEventListener("pointerleave", leave);
  };
}

/**
 * Anime une page entière. Deux modes :
 * - attributs explicites : data-split, data-split-now, data-reveal, data-speed, data-count, data-clip, data-magnetic, data-words
 * - mode automatique (si la page n'a pas data-motion="manual") : h1 révélé + formulaires, cartes, images en fondu.
 * Retourne un gsap.context à revert() quand la page part.
 */
export function createPageMotion(root) {
  if (!root || !(root instanceof Element)) return null;
  const ctx = gsap.context(() => {
    const mm = gsap.matchMedia();
    mm.add({
      motion: "(prefers-reduced-motion: no-preference)",
      desktop: "(min-width: 900px)",
    }, (context) => {
      if (!context.conditions.motion) return;
      const q = (selector) => Array.from(root.querySelectorAll(selector));
      const manual = root.dataset.motion === "manual";

      q("[data-split-now]").forEach((el, index) => splitReveal(el, { immediate: true, delay: index * 0.08 }));
      q("[data-split]").forEach((el) => splitReveal(el));
      q("[data-words]").forEach(wordsLightUp);
      q("[data-count]").forEach(counter);
      q("[data-clip]").forEach(clipReveal);
      if (context.conditions.desktop) q("[data-speed]").forEach(parallax);

      const reveals = q("[data-reveal]");
      if (!manual) {
        q("h1:not([data-split]):not([data-split-now])").forEach((el) => splitReveal(el, { immediate: true }));
        reveals.push(...q("h2:not([data-split]), form, article, aside, img, .vehicle-card, table"));
      }
      batchReveal(outermost([...new Set(reveals)]).filter((el) => !el.closest("[data-split], [data-split-now]")));

      const cleanups = q("[data-magnetic]").map((el) => magnetic(el));
      return () => cleanups.forEach((fn) => fn());
    });
  }, root);

  ScrollTrigger.sort();
  ScrollTrigger.refresh();
  return ctx;
}
