import { reactive } from "vue";

const WEEKLY_DISCOUNT = 0.1; // 10% off for weekly
const MONTHLY_DISCOUNT = 0.2; // 20% off for monthly

const state = reactive({
  selection: null,
});

function setSelection(selection) {
  // selection: { vehicule, options, duration }
  state.selection = selection;
}

function clearSelection() {
  state.selection = null;
}

function computeBasePrice(vehicule, options = {}) {
  const base = vehicule && vehicule.prix ? Number(vehicule.prix) : 50;
  let price = base;
  if (options.gps) price += 5;
  if (options.siegeEnfant) price += 3;
  if (options.climatisation) price += 4;
  if (options.carburant === "essence" || options.carburant === "gazoil")
    price += 2;
  if (options.carburant === "electrique") price += 5;
  if (options.siegesSupplementaires) price += options.siegesSupplementaires * 3;
  return price;
}

function computeTotals(vehicule, options = {}) {
  const daily = computeBasePrice(vehicule, options);
  const weeklyNormal = daily * 7;
  const weeklyDiscounted = Math.round(weeklyNormal * (1 - WEEKLY_DISCOUNT));
  const monthlyNormal = daily * 30;
  const monthlyDiscounted = Math.round(monthlyNormal * (1 - MONTHLY_DISCOUNT));

  return {
    daily: Math.round(daily),
    weeklyNormal: Math.round(weeklyNormal),
    weeklyDiscounted,
    monthlyNormal: Math.round(monthlyNormal),
    monthlyDiscounted,
  };
}

export default {
  state,
  setSelection,
  clearSelection,
  computeBasePrice,
  computeTotals,
  WEEKLY_DISCOUNT,
  MONTHLY_DISCOUNT,
};
