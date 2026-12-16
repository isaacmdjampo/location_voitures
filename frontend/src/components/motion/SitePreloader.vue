<template>
  <div v-if="visible" ref="root" class="preloader" role="status" aria-live="polite">
    <span class="sr-only">Chargement de Locavia</span>
    <div class="preloader__brand" aria-hidden="true">
      <span v-for="(letter, index) in letters" :key="index" class="preloader__letter"><span>{{ letter }}</span></span>
    </div>
    <div class="preloader__bottom" aria-hidden="true">
      <span class="preloader__tag">Location de voitures · Abidjan</span>
      <span class="preloader__count"><span ref="count">0</span>%</span>
    </div>
    <div class="preloader__bar" aria-hidden="true"><span ref="bar"></span></div>
  </div>
</template>

<script setup>
// Intro façon studio : compteur 0→100 pendant le chargement des polices,
// lettres qui montent, puis le panneau se retire vers le haut.
// Sécurité : quoi qu'il arrive, le préloader disparaît au bout de 6 s.
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { gsap, motionState, prefersReducedMotion, startScroll, stopScroll } from "../../motion";

const emit = defineEmits(["done"]);
const visible = ref(true);
const root = ref(null);
const count = ref(null);
const bar = ref(null);
const letters = Array.from("LOCAVIA");
let safetyTimer = 0;

function markReady() {
  if (motionState.ready) return;
  motionState.ready = true;
  startScroll();
  emit("done");
}

function finish() {
  clearTimeout(safetyTimer);
  markReady();
  visible.value = false;
}

onMounted(async () => {
  safetyTimer = setTimeout(finish, 6000);
  if (prefersReducedMotion()) { finish(); return; }
  try {
    await nextTick();
    stopScroll();
    const progress = { value: 0 };
    const fontsReady = document.fonts?.ready ?? Promise.resolve();
    const letterSpans = root.value.querySelectorAll(".preloader__letter > span");

    const intro = gsap.timeline();
    intro.from(letterSpans, { yPercent: 110, duration: 1, ease: "expo.out", stagger: 0.05 }, 0)
      .from(root.value.querySelector(".preloader__bottom"), { autoAlpha: 0, y: 12, duration: 0.6 }, 0.2)
      .to(progress, {
        value: 100,
        duration: 1.5,
        ease: "power2.inOut",
        onUpdate: () => {
          if (count.value) count.value.textContent = Math.round(progress.value);
          if (bar.value) bar.value.style.transform = `scaleX(${progress.value / 100})`;
        },
      }, 0.1);

    // Sortie seulement quand l'intro est jouée ET les polices prêtes (évite un saut de typo au reveal).
    await Promise.all([
      intro.then(),
      Promise.race([fontsReady, new Promise((resolve) => setTimeout(resolve, 2500))]),
    ]);

    if (!root.value) { finish(); return; }
    gsap.timeline({ onComplete: finish })
      .to(letterSpans, { yPercent: -110, duration: 0.7, ease: "power3.in", stagger: 0.03 })
      .to(root.value, { yPercent: -100, duration: 1, ease: "expo.inOut" }, "-=0.25")
      .add(markReady, 0.5); // la page lance son entrée juste quand le panneau commence à remonter
  } catch (error) {
    console.warn("Préloader ignoré :", error);
    finish();
  }
});

onBeforeUnmount(() => clearTimeout(safetyTimer));
</script>

<style scoped>
.preloader {
  position: fixed;
  inset: 0;
  z-index: 400;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: var(--gutter);
  background: var(--bg);
  color: var(--text);
}

.preloader__brand {
  display: flex;
  justify-content: center;
  font-family: var(--font-display);
  font-weight: 800;
  font-size: clamp(3.5rem, 16vw, 15rem);
  line-height: 0.9;
  letter-spacing: -0.05em;
}

.preloader__letter { display: inline-block; overflow: hidden; }
.preloader__letter > span { display: inline-block; }
.preloader__letter:nth-child(n + 5) { color: var(--accent-text); }

.preloader__bottom {
  position: absolute;
  right: var(--gutter);
  bottom: calc(var(--gutter) + 12px);
  left: var(--gutter);
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  color: var(--muted);
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
}

.preloader__count { font-family: var(--font-display); font-size: clamp(2rem, 5vw, 4rem); color: var(--text); letter-spacing: -0.03em; }

.preloader__bar { position: absolute; right: 0; bottom: 0; left: 0; height: 2px; background: var(--line); }
.preloader__bar span { display: block; height: 100%; background: var(--accent); transform: scaleX(0); transform-origin: left; }
</style>
