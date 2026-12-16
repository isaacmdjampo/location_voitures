import { createApp } from "vue";
import { createPinia } from "pinia";
import App from "./App.vue";
import router from "./router";
import "./style.css";

// Ancienne sélection mémorisée par la première version du site (prix en euros) : plus utilisée.
try { localStorage.removeItem("reservation_selection"); } catch { /* stockage indisponible */ }

createApp(App).use(createPinia()).use(router).mount("#app");
