// frontend/src/router/adminRoutes.js
import AdminDashboard from "../pages/admin/AdminDashboard.vue";
import AdminCars from "../pages/admin/AdminCars.vue";
import AdminAddCar from "../pages/admin/AdminAddCar.vue";
import AdminEditCar from "../pages/admin/AdminEditCar.vue";
import AdminCarDetails from "../pages/admin/AdminCarDetails.vue";
import AdminRequests from "../pages/admin/AdminRequests.vue";

export default [
  {
    path: "/admin",
    name: "AdminDashboard",
    component: AdminDashboard,
    meta: { requiresAuth: true, admin: true },
  },
  {
    path: "/admin/cars",
    name: "AdminCars",
    component: AdminCars,
    meta: { requiresAuth: true, admin: true },
  },
  {
    path: "/admin/cars/add",
    name: "AdminAddCar",
    component: AdminAddCar,
    meta: { requiresAuth: true, admin: true },
  },
  {
    path: "/admin/cars/:id/edit",
    name: "AdminEditCar",
    component: AdminEditCar,
    meta: { requiresAuth: true, admin: true },
    props: true,
  },
  {
    path: "/admin/cars/:id",
    name: "AdminCarDetails",
    component: AdminCarDetails,
    meta: { requiresAuth: true, admin: true },
    props: true,
  },
  {
    path: "/admin/requests",
    name: "AdminRequests",
    component: AdminRequests,
    meta: { requiresAuth: true, admin: true },
  },
];
