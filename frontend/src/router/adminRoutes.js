// frontend/src/router/adminRoutes.js

export default [
  {
    path: "/admin/login",
    name: "AdminLogin",
    component: () => import("../pages/admin/AdminLogin.vue"),
    meta: { titre: "Espace agence" },
  },
  {
    path: "/admin",
    name: "AdminDashboard",
    component: () => import("../pages/admin/AdminDashboard.vue"),
    meta: { admin: true },
  },
  {
    path: "/admin/cars",
    name: "AdminCars",
    component: () => import("../pages/admin/AdminCars.vue"),
    meta: { admin: true },
  },
  {
    path: "/admin/cars/add",
    name: "AdminAddCar",
    component: () => import("../pages/admin/AdminAddCar.vue"),
    meta: { admin: true },
  },
  {
    path: "/admin/cars/:id/edit",
    name: "AdminEditCar",
    component: () => import("../pages/admin/AdminEditCar.vue"),
    meta: { admin: true },
    props: true,
  },
  {
    path: "/admin/cars/:id",
    name: "AdminCarDetails",
    component: () => import("../pages/admin/AdminCarDetails.vue"),
    meta: { admin: true },
    props: true,
  },
  {
    path: "/admin/reservations",
    name: "AdminReservations",
    component: () => import("../pages/admin/AdminReservations.vue"),
    meta: { admin: true, titre: "Réservations" },
  },
  {
    path: "/admin/reservations/:reference",
    name: "AdminReservation",
    component: () => import("../pages/admin/AdminReservation.vue"),
    meta: { admin: true, titre: "Réservation" },
    props: true,
  },
  // Ancienne page « Demandes » remplacée par la gestion des réservations.
  { path: "/admin/requests", redirect: { name: "AdminReservations" } },
  {
    path: "/admin/messages",
    name: "AdminMessages",
    component: () => import("../pages/admin/AdminMessages.vue"),
    meta: { admin: true },
  },
];
