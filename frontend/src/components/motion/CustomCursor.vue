<template>
  <div v-if="enabled" aria-hidden="true">
    <div ref="ring" class="cursor-ring is-hidden" :class="{ 'is-hover': hovering, 'has-label': Boolean(label) }"><span>{{ label }}</span></div>
    <div ref="dot" class="cursor-dot is-hidden"></div>
  </div>
</template>

<script setup>
// Curseur en deux couches : un point qui suit la souris instantanément et un anneau
// qui la rattrape avec inertie. data-cursor="Voir" sur un élément affiche un libellé.
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { gsap } from "../../motion";

const enabled = ref(false);
const ring = ref(null);
const dot = ref(null);
const hovering = ref(false);
const label = ref("");
let ringX; let ringY; let dotX; let dotY;

const INTERACTIVE = "a, button, [role='link'], [data-cursor], label, select, summary";

function onMove(event) {
  dotX?.(event.clientX); dotY?.(event.clientY);
  ringX?.(event.clientX); ringY?.(event.clientY);
  ring.value?.classList.remove("is-hidden");
  dot.value?.classList.remove("is-hidden");
}

function onOver(event) {
  if (!ring.value || !dot.value) return;
  const target = event.target?.closest?.(INTERACTIVE);
  hovering.value = Boolean(target);
  label.value = target?.dataset?.cursor || "";
  gsap.to(ring.value, { scale: label.value ? 2 : target ? 1.5 : 1, duration: 0.45, ease: "power3.out" });
  gsap.to(dot.value, { scale: target ? 0 : 1, duration: 0.3, ease: "power3.out" });
}

function onLeaveWindow() {
  ring.value?.classList.add("is-hidden");
  dot.value?.classList.add("is-hidden");
}

function onDown() { if (ring.value) gsap.to(ring.value, { scale: "*=0.8", duration: 0.2 }); }
function onUp(event) { onOver(event); }

onMounted(async () => {
  const fine = window.matchMedia("(pointer: fine)").matches;
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (!fine || reduce) return;
  enabled.value = true;
  await nextTick();
  document.documentElement.classList.add("has-custom-cursor");
  dotX = gsap.quickTo(dot.value, "x", { duration: 0.08, ease: "power3" });
  dotY = gsap.quickTo(dot.value, "y", { duration: 0.08, ease: "power3" });
  ringX = gsap.quickTo(ring.value, "x", { duration: 0.55, ease: "power3" });
  ringY = gsap.quickTo(ring.value, "y", { duration: 0.55, ease: "power3" });
  window.addEventListener("pointermove", onMove, { passive: true });
  document.addEventListener("pointerover", onOver, { passive: true });
  document.addEventListener("pointerleave", onLeaveWindow);
  window.addEventListener("pointerdown", onDown);
  window.addEventListener("pointerup", onUp);
});

onBeforeUnmount(() => {
  document.documentElement.classList.remove("has-custom-cursor");
  window.removeEventListener("pointermove", onMove);
  document.removeEventListener("pointerover", onOver);
  document.removeEventListener("pointerleave", onLeaveWindow);
  window.removeEventListener("pointerdown", onDown);
  window.removeEventListener("pointerup", onUp);
});
</script>
