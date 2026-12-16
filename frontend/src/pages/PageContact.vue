<template>
  <div class="contact" data-motion="manual">
    <section class="contact__hero">
      <p class="eyebrow" data-reveal>Une question ?</p>
      <h1 data-split-now>Parlons de votre<br /><em class="font-serif-accent">prochain trajet.</em></h1>
    </section>

    <section class="contact__body">
      <aside class="contact__aside" data-reveal>
        <p class="contact__intro">Une question sur un véhicule, une réservation ou nos conditions ? Écrivez-nous, l'équipe répond en général dans l'heure.</p>
        <a href="tel:+2250123456789" class="contact__line" data-cursor="Appeler"><small>Téléphone</small><span>+225 01 23 45 67 89</span></a>
        <a href="mailto:info@locationvoitures.ci" class="contact__line" data-cursor="Écrire"><small>Email</small><span>info@locationvoitures.ci</span></a>
        <div class="contact__line"><small>Agence</small><span>Abidjan, Côte d'Ivoire</span></div>
        <div class="contact__hours">
          <div><span>Lundi – Vendredi</span><strong>08:00 – 18:00</strong></div>
          <div><span>Week-end</span><strong>09:00 – 16:00</strong></div>
        </div>
      </aside>

      <div class="contact__panel" data-reveal>
        <Transition name="swap" mode="out-in">
          <div v-if="sent" key="sent" class="contact__sent" role="status">
            <span class="contact__check" aria-hidden="true">✓</span>
            <h2>Merci {{ sentName }} !</h2>
            <p>Votre message est bien parti. Nous vous répondons à l'adresse indiquée, en général dans l'heure.</p>
            <button type="button" class="btn btn-ghost" @click="sent = false">Écrire un autre message</button>
          </div>

          <form v-else key="form" class="contact__form" @submit.prevent="submitForm">
            <label>
              <span>Nom complet</span>
              <input id="nom" v-model.trim="form.nom" type="text" required autocomplete="name" placeholder="Votre nom" />
            </label>
            <label>
              <span>Email</span>
              <input id="email" v-model.trim="form.email" type="email" required autocomplete="email" placeholder="vous@exemple.com" />
            </label>
            <label>
              <span>Téléphone <i>(facultatif)</i></span>
              <input id="phone" v-model.trim="form.phone" type="tel" autocomplete="tel" placeholder="+225 …" />
            </label>
            <fieldset>
              <legend>Sujet</legend>
              <div class="contact__chips">
                <label v-for="subject in subjects" :key="subject.value" class="contact__chip">
                  <input v-model="form.sujet" type="radio" name="sujet" :value="subject.value" />
                  <span>{{ subject.label }}</span>
                </label>
              </div>
            </fieldset>
            <label class="contact__full">
              <span>Votre message</span>
              <textarea id="message" v-model="form.message" rows="5" required placeholder="Écrivez votre message ici…"></textarea>
            </label>
            <div class="contact__submit">
              <p>Vos informations servent uniquement à répondre à votre demande.</p>
              <button type="submit" class="btn btn-primary" data-magnetic>Envoyer le message <span class="btn-arrow" aria-hidden="true">→</span></button>
            </div>
          </form>
        </Transition>
      </div>
    </section>
  </div>
</template>

<script>
const emptyForm = () => ({ nom: "", email: "", phone: "", sujet: "reservation", message: "" });

export default {
  name: "PageContact",
  data() {
    return {
      form: emptyForm(),
      sent: false,
      sentName: "",
      subjects: [
        { value: "reservation", label: "Réservation" },
        { value: "vehicule", label: "Un véhicule" },
        { value: "autre", label: "Autre" },
      ],
    };
  },
  methods: {
    submitForm() {
      // En attendant l'API Laravel (POST /api/contact), le message reste local.
      this.sentName = this.form.nom.split(" ")[0];
      this.sent = true;
      this.form = emptyForm();
    },
  },
};
</script>

<style scoped>
.contact { color: var(--text); }
.contact em { color: var(--accent-text); }
.contact__hero { padding: 0 var(--gutter); }
.contact__hero h1 { margin-top: 1.4rem; font-size: clamp(3rem, 9vw, 9.5rem); font-weight: 800; line-height: 0.9; letter-spacing: -0.05em; }

.contact__body {
  display: grid;
  gap: clamp(40px, 5vw, 72px);
  margin-top: clamp(56px, 7vw, 110px);
  padding: 0 var(--gutter);
}

@media (min-width: 1000px) {
  .contact__body { grid-template-columns: 0.8fr 1.2fr; align-items: start; }
}

.contact__intro { max-width: 34ch; margin-bottom: 2rem; color: var(--muted); font-size: 1.05rem; line-height: 1.65; }

.contact__line {
  display: grid;
  gap: 0.3rem;
  border-top: 1px solid var(--line);
  padding: 1.2rem 0;
}

.contact__line small { font-size: 0.68rem; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase; color: var(--muted); }
.contact__line span { font-family: var(--font-display); font-size: clamp(1.3rem, 2.2vw, 1.8rem); font-weight: 600; letter-spacing: -0.02em; transition: color 300ms ease; }
a.contact__line:hover span { color: var(--accent-text); }

.contact__hours { display: grid; gap: 0.6rem; border-top: 1px solid var(--line); padding-top: 1.2rem; font-size: 0.95rem; }
.contact__hours div { display: flex; justify-content: space-between; gap: 1rem; color: var(--muted); }
.contact__hours strong { color: var(--text); }

.contact__panel { border: 1px solid var(--line); border-radius: 28px; background: var(--surface); padding: clamp(24px, 4vw, 48px); }

.contact__form { display: grid; gap: 1.6rem; }
@media (min-width: 700px) { .contact__form { grid-template-columns: 1fr 1fr; } }
.contact__form > label, .contact__form fieldset { display: grid; gap: 0.5rem; }
.contact__form fieldset, .contact__full, .contact__submit { grid-column: 1 / -1; }

.contact__form label > span, .contact__form legend {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--muted);
}

.contact__form legend { margin-bottom: 0.7rem; }
.contact__form label > span i { font-style: normal; letter-spacing: 0.05em; text-transform: none; opacity: 0.7; }

.contact__form :is(input[type="text"], input[type="email"], input[type="tel"], textarea) {
  width: 100%;
  border: 0;
  border-bottom: 1px solid var(--line-strong);
  background: transparent;
  padding: 0.6rem 0;
  color: var(--text);
  font-size: 1.1rem;
  transition: border-color 300ms ease;
}

.contact__form :is(input, textarea):focus { outline: none; border-color: var(--accent-text); }
.contact__form textarea { resize: vertical; }
.contact__form ::placeholder { color: oklch(0.55 0.015 255); }

.contact__chips { display: flex; flex-wrap: wrap; gap: 0.6rem; }
.contact__chip { position: relative; }
.contact__chip input { position: absolute; opacity: 0; pointer-events: none; }

.contact__chip span {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  padding: 0 1.1rem;
  font-size: 0.92rem;
  font-weight: 600;
  letter-spacing: normal;
  text-transform: none;
  color: var(--text);
  transition: background 300ms ease, color 300ms ease, border-color 300ms ease;
}

.contact__chip input:checked + span { border-color: var(--accent); background: var(--accent); color: var(--accent-ink); }
.contact__chip input:focus-visible + span { outline: 3px solid var(--accent); outline-offset: 3px; }

.contact__submit { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
.contact__submit p { max-width: 30ch; color: var(--muted); font-size: 0.85rem; }

.contact__sent { display: grid; justify-items: start; gap: 1.2rem; padding: 2rem 0; }
.contact__sent h2 { font-size: clamp(2.2rem, 4.5vw, 3.8rem); font-weight: 800; letter-spacing: -0.04em; }
.contact__sent p { max-width: 40ch; color: var(--muted); line-height: 1.6; }

.contact__check {
  display: grid;
  width: 64px;
  height: 64px;
  place-items: center;
  border-radius: 50%;
  background: var(--accent);
  color: var(--accent-ink);
  font-size: 1.8rem;
  font-weight: 800;
  animation: pop 700ms var(--ease-out) both;
}

@keyframes pop {
  0% { transform: scale(0); }
  60% { transform: scale(1.15); }
  100% { transform: scale(1); }
}

.swap-enter-active, .swap-leave-active { transition: opacity 400ms ease, transform 500ms var(--ease-out); }
.swap-enter-from { opacity: 0; transform: translateY(20px); }
.swap-leave-to { opacity: 0; transform: translateY(-12px); }

@media (prefers-reduced-motion: reduce) {
  .contact__check { animation: none; }
  .swap-enter-active, .swap-leave-active { transition: none; }
}
</style>
