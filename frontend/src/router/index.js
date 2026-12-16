import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "../stores/auth";
import { redirectionSure } from "./redirection";

// Pages utilisateur
import Accueil from "../pages/Accueil.vue";
import PageVehicule from "../pages/PageVehicule.vue";
import PageContact from "../pages/PageContact.vue";
import PageApropos from "../pages/PageApropos.vue";

// Routes admin
import adminRoutes from "./adminRoutes";

const userRoutes = [
  { path: "/", name: "Accueil", component: Accueil },
  { path: "/vehicules", name: "PageVehicules", component: PageVehicule },
  { path: "/contact", name: "PageContact", component: PageContact },
  { path: "/apropos", name: "PageApropos", component: PageApropos },
  { path: "/vehicule/:id", name: "DetailVehicule", component: () => import("../pages/DetailVehicule.vue") },
  // Un seul parcours pour « Réserver » (date future) et « Louer aujourd'hui » (départ le jour même).
  { path: "/reservation/:id", name: "Reservation", component: () => import("../pages/reservation/Tunnel.vue"), meta: { titre: "Réserver" } },
  { path: "/louer/:id", name: "Louer", component: () => import("../pages/reservation/Tunnel.vue"), meta: { titre: "Louer aujourd'hui" } },
  { path: "/ma-reservation/:reference/recu", name: "Recu", component: () => import("../pages/reservation/Recu.vue"), meta: { titre: "Reçu de paiement" } },
  { path: "/ma-reservation/:reference?", name: "MaReservation", component: () => import("../pages/reservation/MaReservation.vue"), meta: { titre: "Ma réservation" } },
];

// Comptes clients
const compteRoutes = [
  { path: "/connexion", name: "Connexion", component: () => import("../pages/compte/Connexion.vue"), meta: { invite: true, titre: "Connexion" } },
  { path: "/inscription", name: "Inscription", component: () => import("../pages/compte/Inscription.vue"), meta: { invite: true, titre: "Créer un compte" } },
  { path: "/mot-de-passe/oublie", name: "MotDePasseOublie", component: () => import("../pages/compte/MotDePasseOublie.vue"), meta: { titre: "Mot de passe oublié" } },
  { path: "/mot-de-passe/nouveau", name: "NouveauMotDePasse", component: () => import("../pages/compte/NouveauMotDePasse.vue"), meta: { titre: "Nouveau mot de passe" } },
  { path: "/email/confirmer", name: "ConfirmerEmail", component: () => import("../pages/compte/ConfirmerEmail.vue"), meta: { titre: "Confirmation de l'adresse e-mail" } },
  { path: "/compte/reservations", name: "MesReservations", component: () => import("../pages/compte/MesReservations.vue"), meta: { compte: true, titre: "Mes réservations" } },
  { path: "/compte", name: "MonCompte", component: () => import("../pages/compte/MonCompte.vue"), meta: { compte: true, titre: "Mon espace" } },
];

// La page 404 attrape toute adresse inconnue : elle doit rester en dernier.
const notFound = { path: "/:pathMatch(.*)*", name: "NotFound", component: () => import("../pages/PageIntrouvable.vue"), meta: { titre: "Page introuvable" } };

const routes = [...userRoutes, ...compteRoutes, ...adminRoutes, notFound];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

/**
 * Contrôle d'accès. La vraie protection est côté serveur (chaque route de l'API vérifie la session
 * et le rôle) ; ici on évite seulement d'afficher une page à quelqu'un qui n'y a pas accès.
 */
router.beforeEach(async (to) => {
  const auth = useAuthStore();
  const besoinSession = to.name === "AdminLogin" || to.matched.some((r) => r.meta.compte || r.meta.admin || r.meta.invite);
  if (besoinSession && !auth.charge) await auth.charger();

  if (to.meta.admin && !auth.estAdmin) {
    return { name: "AdminLogin", query: { redirect: to.fullPath } };
  }
  if (to.meta.compte && !auth.connecte) {
    return { name: "Connexion", query: { redirect: to.fullPath, motif: "session" } };
  }
  if (to.meta.invite && auth.connecte) {
    return redirectionSure(to.query.redirect, auth.estAdmin ? "/admin" : "/compte");
  }
  if (to.name === "AdminLogin" && auth.estAdmin) {
    return { name: "AdminDashboard" };
  }
  return true;
});

router.afterEach((to) => {
  if (to.meta.titre) document.title = `${to.meta.titre} — Locavia`;
});

export default router;
