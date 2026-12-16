// Thème clair / sombre du site public.
// Le thème initial est posé dans index.html (avant l'affichage, pour éviter un flash) :
// choix mémorisé, sinon réglage du système, sinon sombre.
import { ref } from "vue";

const STORAGE_KEY = "locavia-theme";
const META_COLORS = { dark: "#0c1017", light: "#f8f5ef" };

export const theme = ref(document.documentElement.dataset.theme === "light" ? "light" : "dark");

function apply(next) {
  document.documentElement.dataset.theme = next;
  theme.value = next;
  document.querySelector('meta[name="theme-color"]')?.setAttribute("content", META_COLORS[next]);
  try { localStorage.setItem(STORAGE_KEY, next); } catch { /* stockage indisponible : le choix vaut pour cette visite */ }
}

/**
 * Change de thème. Si le navigateur le permet, le nouveau thème s'ouvre en cercle
 * à partir du point cliqué ; sinon le changement est immédiat.
 */
export function toggleTheme(event) {
  const next = theme.value === "dark" ? "light" : "dark";
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (!document.startViewTransition || reduce) {
    apply(next);
    return;
  }

  const x = event?.clientX ?? window.innerWidth / 2;
  const y = event?.clientY ?? 0;
  const radius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

  try {
    const transition = document.startViewTransition(() => apply(next));
    transition.ready.then(() => {
      document.documentElement.animate(
        { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
        { duration: 650, easing: "cubic-bezier(0.76, 0, 0.24, 1)", pseudoElement: "::view-transition-new(root)" },
      );
    }).catch(() => {});
  } catch {
    apply(next);
  }
}
