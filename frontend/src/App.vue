<template>
  <div id="app" class="relative min-h-screen flex flex-col">
    <!-- Header -->
    <nav
      class="fixed top-0 left-0 w-full z-50 transition-colors duration-300"
      :class="navClasses"
    >
      <div class="p-4 flex justify-between items-center">
        <div class="logo font-bold text-xl">LogoLocation</div>
        <ul class="flex space-x-6">
          <li>
            <router-link to="/" :class="linkClasses">Accueil</router-link>
          </li>
          <li>
            <router-link to="/vehicules" :class="linkClasses"
              >Véhicules</router-link
            >
          </li>
          <li>
            <router-link to="/contact" :class="linkClasses"
              >Contact</router-link
            >
          </li>
          <li>
            <router-link to="/apropos" :class="linkClasses"
              >À propos</router-link
            >
          </li>
        </ul>
      </div>
    </nav>

    <!-- Contenu principal -->
    <main class="flex-1 mt-20 px-6">
      <router-view></router-view>
    </main>

    <!-- Footer  -->
    <footer class="bg-blue-100 text-gray-800 py-12 mt-12">
      <div class="container mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
          <h3 class="font-bold mb-2">LocationVoitures</h3>
          <p class="text-sm">
            &copy; 2025 LocationVoitures. Tous droits réservés.
          </p>
          <p class="text-sm mt-2">Contact : info@locationvoitures.ci</p>
        </div>
        <div>
          <h4 class="font-semibold mb-2">Liens utiles</h4>
          <ul class="text-sm space-y-1">
            <li><router-link to="/vehicules">Véhicules</router-link></li>
            <li><router-link to="/contact">Contact</router-link></li>
            <li><router-link to="/apropos">À propos</router-link></li>
          </ul>
        </div>
        <div>
          <h4 class="font-semibold mb-2">Nos coordonnées</h4>
          <p class="text-sm">Email : info@locationvoitures.ci</p>
          <p class="text-sm">Téléphone : +225 01 23 45 67 89</p>
          <p class="text-sm mt-2">Adresse : Abidjan, Côte d'Ivoire</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
export default {
  name: "App",
  data() {
    return {
      headerScrolled: false,
    };
  },
  mounted() {
    window.addEventListener("scroll", this.handleScroll);
  },
  beforeUnmount() {
    window.removeEventListener("scroll", this.handleScroll);
  },
  methods: {
    handleScroll() {
      this.headerScrolled = window.scrollY > 40;
    },
  },
  computed: {
    isHome() {
      return this.$route && this.$route.path === "/";
    },
    // navClasses détermine le fond de l'en-tête et la couleur de texte de base
    navClasses() {
      // Default state: white background with blue text
      // Scrolled state: blue background with white text
      return this.headerScrolled
        ? "bg-blue-500 text-white shadow-md"
        : "bg-white text-blue-700";
    },
    // linkClasses détermine la couleur des liens en fonction de l'état de la page et du scroll
    linkClasses() {
      // Les liens suivent la couleur de la navbar : bleu quand non scrolé, blanc quand scrolé
      return this.headerScrolled
        ? "text-white px-2 py-1 rounded"
        : "text-blue-700 px-2 py-1 rounded";
    },
  },
};
</script>

<style>
body {
  padding: 0;
  margin: 0;
  font-family: "Arial", sans-serif;
  box-sizing: border-box;
}

nav a {
  text-decoration: none;
  color: inherit;
}

/* Animation header (slide vers le bas) */
.slide-down-enter-active,
.slide-down-leave-active {
  transition: all 0.5s ease;
}
.slide-down-enter-from {
  opacity: 0;
  transform: translateY(-100%);
}
.slide-down-leave-to {
  opacity: 0;
  transform: translateY(-100%);
}

/* Animation footer (slide vers le haut) */
.slide-up-enter-active,
.slide-up-leave-active {
  transition: all 0.5s ease;
}
.slide-up-enter-from {
  opacity: 0;
  transform: translateY(100%);
}
.slide-up-leave-to {
  opacity: 0;
  transform: translateY(100%);
}

#app {
  width: 100%;
  overflow-x: hidden;
}

/* Removed hover color rule to disable hover effects on navbar links */
</style>
