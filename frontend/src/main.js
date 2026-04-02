import { createApp } from "vue";
import App from "./App.vue";
import "./style.css"; // ton fichier Tailwind

// === Router ===
import router from "./router";

// === Pinia ===
import { createPinia } from "pinia";

// === Axios ===
import axios from "axios";

// === Reservation Store ===
import reservationStore from "./magasins/useReservation.js";

const app = createApp(App);

// Load saved reservation selection from localStorage
reservationStore.state.selection = localStorage.getItem("reservation_selection")
  ? JSON.parse(localStorage.getItem("reservation_selection"))
  : null;

// utilisation de Pinia
app.use(createPinia());

// utilisation du Router
app.use(router);

// Configuration globale d’Axios
app.config.globalProperties.$axios = axios;

app.mount("#app");
