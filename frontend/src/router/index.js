import { createRouter, createWebHistory } from "vue-router";

// Import des pages utilisateur
import Accueil from "../pages/Accueil.vue";
import PageVehicule from "../pages/PageVehicule.vue";
import PageContact from "../pages/PageContact.vue";
import PageApropos from "../pages/PageApropos.vue";

// Import des routes admin
import adminRoutes from "./adminRoutes";

// Définir les routes utilisateur
const userRoutes = [
  {
    path: "/",
    name: "Accueil",
    component: Accueil,
  },
  {
    path: "/vehicules",
    name: "PageVehicules",
    component: PageVehicule,
  },
  {
    path: "/contact",
    name: "PageContact",
    component: PageContact,
  },
  {
    path: "/apropos",
    name: "PageApropos",
    component: PageApropos,
  },
  {
    path: "/vehicule/:id",
    name: "DetailVehicule",
    component: () => import("../pages/DetailVehicule.vue"),
  },
  {
    path: "/reservation/:id",
    name: "Reservation",
    component: () => import("../pages/Reservation.vue"),
  },
  {
    path: "/louer/:id",
    name: "Louer",
    component: () => import("../pages/Louer.vue"),
  },
];

// Fusion des routes utilisateur + admin
const routes = [...userRoutes, ...adminRoutes];

// Créer le router
const router = createRouter({
  history: createWebHistory(),
  routes,
});

export default router;
