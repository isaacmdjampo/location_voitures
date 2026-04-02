<template>
  <article :class="cardClasses" aria-label="Carte véhicule">
    <!-- Zone cliquable pour ouvrir la page détail -->
    <div
      :class="imageWrapperClasses"
      class="cursor-pointer"
      @click="$emit('openDetails', vehicule)"
    >
      <img
        :src="vehicule.image"
        :alt="vehicule.nom"
        class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-300"
        loading="lazy"
      />
    </div>

    <div :class="contentClasses">
      <!-- Titre cliquable -->
      <h3
        :class="titleClasses + ' cursor-pointer hover:text-blue-600 transition'"
        @click="$emit('openDetails', vehicule)"
      >
        {{ vehicule.nom }}
      </h3>

      <p
        class="text-gray-600 text-xs cursor-pointer"
        @click="$emit('openDetails', vehicule)"
      >
        {{ vehicule.serie }}
      </p>

      <ul
        class="text-gray-500 text-xs mt-2 space-y-1 cursor-pointer"
        @click="$emit('openDetails', vehicule)"
      >
        <li><strong>Marque :</strong> {{ vehicule.marque }}</li>
        <li><strong>Année :</strong> {{ vehicule.annee }}</li>
        <li><strong>Carburant :</strong> {{ vehicule.carburant }}</li>
        <li><strong>Transmission :</strong> {{ vehicule.transmission }}</li>
      </ul>

      <div class="mt-3 flex flex-col gap-2">
        <p class="text-xs font-medium">
          <span
            :class="
              vehicule.disponibilite
                ? 'text-green-600'
                : highlightUnavailable
                ? 'text-red-600'
                : 'text-gray-500'
            "
          >
            {{ vehicule.disponibilite ? "Disponible" : "En cours d'usage" }}
          </span>
        </p>
        <div class="flex gap-2">
          <button
            @click="$emit('reserve', vehicule)"
            :aria-label="`Réserver ${vehicule.nom}`"
            class="reserver flex-1 px-3 py-2 rounded-md text-sm font-medium"
          >
            Réserver
          </button>

          <button
            @click="$emit('rent', vehicule)"
            :aria-label="`Louer ${vehicule.nom}`"
            class="louer flex-1 px-3 py-2 rounded-md text-sm font-medium"
          >
            Louer
          </button>
        </div>
      </div>
    </div>
  </article>
</template>

<script>
export default {
  name: "VehicleCard",
  props: {
    vehicule: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    highlightUnavailable: { type: Boolean, default: false },
  },
  emits: ["reserve", "rent", "openDetails"],

  computed: {
    cardClasses() {
      return [
        "bg-white rounded-lg shadow-md overflow-hidden transition-all duration-300",
        "hover:shadow-lg hover:scale-[1.03]",
        "w-full max-w-[320px] mx-auto",
      ].join(" ");
    },

    imageWrapperClasses() {
      return "h-36 w-full overflow-hidden";
    },

    contentClasses() {
      return "p-3 text-sm";
    },

    titleClasses() {
      return "font-bold text-base text-center";
    },
  },
};
</script>

<style scoped>
.reserver {
  background-color: #1d4ed8;
  color: #fff;
  border: 1px solid rgba(29, 78, 216, 0.9);
}
.reserver:hover {
  background-color: white;
  color: #1d4ed8;
}
/* .louer {
  background-color: #fff;
  color: #1d4ed8;
  border: 1px solid #1d4ed8;
}
.louer:hover {
  background-color: #eff6ff;
} */
</style>
