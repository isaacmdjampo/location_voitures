<template>
  <section class="auth">
    <div class="auth__visual" aria-hidden="true">
      <img :src="image" alt="" loading="lazy" decoding="async" />
      <div class="auth__quote">
        <p class="eyebrow">Locavia</p>
        <p class="auth__quote-text"><slot name="accroche">La route vous attend.</slot></p>
      </div>
    </div>
    <div class="auth__panel">
      <div class="auth__inner">
        <p class="eyebrow">{{ surtitre }}</p>
        <h1 class="auth__title">{{ titre }}</h1>
        <p v-if="$slots.intro" class="auth__intro"><slot name="intro" /></p>
        <slot />
        <div v-if="$slots.pied" class="auth__foot"><slot name="pied" /></div>
      </div>
    </div>
  </section>
</template>

<script setup>
// Mise en page commune aux écrans de compte : photo à gauche, formulaire à droite.
defineProps({
  surtitre: { type: String, default: "Mon compte" },
  titre: { type: String, required: true },
  image: { type: String, default: "https://images.unsplash.com/photo-1494976388531-d1058494cdd8?auto=format&fit=crop&w=1400&q=75" },
});
</script>

<style scoped>
.auth { display: grid; min-height: calc(100vh - 5rem); }
@media (min-width: 1000px) { .auth { grid-template-columns: 1fr 1fr; } }

.auth__visual { position: relative; display: none; overflow: hidden; margin: 1rem 0 1rem 1rem; border-radius: 28px; }
@media (min-width: 1000px) { .auth__visual { display: block; } }
.auth__visual img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.auth__visual::after { content: ""; position: absolute; inset: 0; background: linear-gradient(to top, oklch(0.12 0.02 255 / 85%), transparent 60%); }
.auth__quote { position: absolute; right: 2.5rem; bottom: 2.5rem; left: 2.5rem; z-index: 1; color: #f5f1ea; }
.auth__quote .eyebrow { color: #f5f1ea; }
.auth__quote-text { margin-top: 1rem; font-family: var(--font-serif); font-size: clamp(2rem, 3.2vw, 3.2rem); font-style: italic; line-height: 1.05; }

.auth__panel { display: grid; place-items: center; padding: 2rem var(--gutter, 1.25rem) 4rem; }
.auth__inner { display: grid; gap: 1.4rem; width: min(100%, 28rem); }
.auth__title { font-family: var(--font-display); font-size: clamp(2.2rem, 5vw, 3.4rem); font-weight: 800; line-height: 0.95; letter-spacing: -0.045em; }
.auth__intro { line-height: 1.65; color: var(--muted); }
.auth__foot { border-top: 1px solid var(--line); padding-top: 1.2rem; font-size: 0.92rem; color: var(--muted); }
</style>
