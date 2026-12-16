<template>
  <div class="about" data-motion="manual">
    <section class="about__hero">
      <p class="eyebrow" data-reveal>L'histoire de Locavia</p>
      <h1 data-split-now>La route commence<br />par la <em class="font-serif-accent">confiance.</em></h1>
      <div class="about__hero-foot">
        <p data-reveal>Nous imaginons une location de voitures plus claire, plus humaine et plus agréable — du premier clic au retour des clés.</p>
        <router-link to="/vehicules" class="btn btn-primary" data-magnetic data-reveal>Découvrir la flotte <span class="btn-arrow" aria-hidden="true">→</span></router-link>
      </div>
    </section>

    <!-- Image qui s'ouvre au scroll, avec parallax interne -->
    <section class="about__visual" aria-hidden="true">
      <div class="about__visual-frame" data-clip>
        <img src="https://images.unsplash.com/photo-1542362567-b07e54358753?auto=format&fit=crop&w=2000&q=85" alt="" data-speed="0.95" />
      </div>
    </section>

    <section class="about__mission">
      <p class="eyebrow" data-reveal>(01) Notre mission</p>
      <p class="about__mission-text" data-words>
        Rendre la location automobile accessible, transparente et confortable pour chaque trajet : un déplacement professionnel, un week-end, ou un départ improvisé.
      </p>
    </section>

    <section class="about__stats" aria-label="Locavia en chiffres">
      <div v-for="stat in stats" :key="stat.label" data-reveal>
        <strong><span :data-count="stat.value" :data-suffix="stat.suffix">{{ stat.value }}{{ stat.suffix }}</span></strong>
        <span>{{ stat.label }}</span>
      </div>
    </section>

    <section class="about__engagements">
      <div class="about__engagements-head">
        <p class="eyebrow" data-reveal>(02) Nos engagements</p>
        <h2 data-split>Tout ce qui rend<br />l'expérience <em class="font-serif-accent">simple.</em></h2>
      </div>
      <ol>
        <li v-for="(engagement, index) in engagements" :key="engagement.title" data-reveal>
          <span>{{ String(index + 1).padStart(2, "0") }}</span>
          <h3>{{ engagement.title }}</h3>
          <p>{{ engagement.text }}</p>
        </li>
      </ol>
    </section>

    <section class="about__quote">
      <blockquote data-split>« Vous choisissez la destination. Nous nous occupons de vous donner envie de prendre la route. »</blockquote>
    </section>
  </div>
</template>

<script>
export default {
  name: "PageApropos",
  data() {
    return {
      stats: [
        { value: 10, suffix: "+", label: "ans d'expérience" },
        { value: 5000, suffix: "+", label: "clients accompagnés" },
        { value: 24, suffix: "/7", label: "assistance" },
        { value: 98, suffix: "%", label: "de satisfaction" },
      ],
      engagements: [
        { title: "Des véhicules suivis", text: "Chaque voiture est contrôlée et préparée avant chaque départ, pour rouler l'esprit serein." },
        { title: "Des tarifs lisibles", text: "Le prix affiché est le prix payé. Les options et remises sont visibles avant votre demande." },
        { title: "Un accompagnement humain", text: "Une équipe joignable avant, pendant et après votre location — sept jours sur sept." },
      ],
    };
  },
};
</script>

<style scoped>
.about { color: var(--text); }
.about h1, .about h2 { font-weight: 800; letter-spacing: -0.05em; }
.about em { color: var(--accent-text); }

.about__hero { padding: 0 var(--gutter); }
.about__hero h1 { margin-top: 1.4rem; font-size: clamp(3rem, 9.5vw, 10rem); line-height: 0.9; }

.about__hero-foot {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 2rem;
  margin-top: clamp(40px, 5vw, 72px);
}

.about__hero-foot p { max-width: 34ch; color: var(--muted); font-size: 1.1rem; line-height: 1.6; }

.about__visual { padding: clamp(56px, 7vw, 96px) var(--gutter) 0; }
.about__visual-frame { position: relative; overflow: hidden; height: clamp(320px, 75vh, 820px); border-radius: 20px; }
.about__visual-frame img { position: absolute; top: -15%; left: 0; width: 100%; height: 130%; object-fit: cover; }

.about__mission { padding: clamp(100px, 13vw, 190px) var(--gutter) 0; }

.about__mission-text {
  max-width: 24ch;
  margin-top: 2rem;
  font-family: var(--font-display);
  font-size: clamp(2rem, 4.8vw, 5rem);
  font-weight: 600;
  line-height: 1.05;
  letter-spacing: -0.035em;
}

.about__stats {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 2.5rem 1.5rem;
  margin: clamp(90px, 11vw, 160px) var(--gutter) 0;
  border-top: 1px solid var(--line);
  padding-top: 2.5rem;
}

.about__stats > div { display: grid; gap: 0.5rem; }
.about__stats strong { font-family: var(--font-display); font-size: clamp(2.2rem, 4.4vw, 4.4rem); white-space: nowrap; line-height: 1; letter-spacing: -0.05em; }
.about__stats > div > span { color: var(--muted); }

@media (min-width: 900px) {
  .about__stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

.about__engagements { padding: clamp(100px, 13vw, 190px) var(--gutter) 0; }
.about__engagements h2 { margin-top: 1.4rem; font-size: clamp(2.6rem, 6.5vw, 6.5rem); line-height: 0.95; }

.about__engagements ol { display: grid; gap: 0; margin-top: clamp(48px, 6vw, 80px); }

.about__engagements li {
  display: grid;
  gap: 0.75rem;
  border-top: 1px solid var(--line);
  padding: 2rem 0;
  transition: padding 500ms var(--ease-out);
}

.about__engagements li:last-child { border-bottom: 1px solid var(--line); }
.about__engagements li span { font-size: 0.8rem; font-weight: 700; color: var(--accent-text); }
.about__engagements li h3 { font-family: var(--font-display); font-size: clamp(1.8rem, 3.4vw, 3rem); font-weight: 700; letter-spacing: -0.035em; }
.about__engagements li p { max-width: 40ch; color: var(--muted); line-height: 1.6; }

@media (min-width: 900px) {
  .about__engagements li { grid-template-columns: 80px 1fr 1fr; align-items: baseline; }
  .about__engagements li:hover { padding-left: 1.5rem; }
}

.about__quote { padding: clamp(100px, 13vw, 190px) var(--gutter) 0; }

.about__quote blockquote {
  max-width: 22ch;
  font-family: var(--font-serif);
  font-size: clamp(2.2rem, 5.5vw, 5.5rem);
  font-style: italic;
  line-height: 1.05;
}
</style>
