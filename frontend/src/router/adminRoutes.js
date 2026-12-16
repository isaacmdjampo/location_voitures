// frontend/src/router/adminRoutes.js
import AdminDashboard from "../pages/admin/AdminDashboard.vue";
import AdminCars from "../pages/admin/AdminCars.vue";
import AdminAddCar from "../pages/admin/AdminAddCar.vue";
import AdminEditCar from "../pages/admin/AdminEditCar.vue";
import AdminCarDetails from "../pages/admin/AdminCarDetails.vue";
import AdminRequests from "../pages/admin/AdminRequests.vue";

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
    component: AdminDashboard,
    meta: { admin: true },
  },
  {
    path: "/admin/cars",
    name: "AdminCars",
    component: AdminCars,
    meta: { admin: true },
  },
  {
    path: "/admin/cars/add",
    name: "AdminAddCar",
    component: AdminAddCar,
    meta: { admin: true },
  },
  {
    path: "/admin/cars/:id/edit",
    name: "AdminEditCar",
    component: AdminEditCar,
    meta: { admin: true },
    props: true,
  },
  {
    path: "/admin/cars/:id",
    name: "AdminCarDetails",
    component: AdminCarDetails,
    meta: { admin: true },
    props: true,
  },
  {
    path: "/admin/requests",
    name: "AdminRequests",
    component: AdminRequests,
    meta: { admin: true },
  },
  {
    path: "/admin/messages",
    name: "AdminMessages",
    component: () => import("../pages/admin/AdminMessages.vue"),
    meta: { admin: true },
  },
];
