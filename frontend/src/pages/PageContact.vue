<template>
  <div class="contact-page bg-gray-50">
    <div class="container mx-auto max-w-6xl px-6 py-16">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Colonne gauche : informations de contact (1/3) -->
        <aside class="lg:col-span-1">
          <div class="bg-blue-50 p-6 rounded-lg shadow">
            <h2 class="text-2xl font-bold mb-2">Contactez-nous</h2>
            <p class="text-gray-700 mb-4">
              Pour toute question ou réservation, utilisez le formulaire ou
              contactez-nous via les coordonnées ci-dessous.
            </p>

            <div class="space-y-3">
              <div>
                <h3 class="font-semibold">Adresse</h3>
                <p class="text-sm text-gray-600">Abidjan, Côte d'Ivoire</p>
              </div>

              <div>
                <h3 class="font-semibold">Téléphone</h3>
                <p class="text-sm text-gray-600">
                  <a href="tel:+2250123456789" class="text-blue-600"
                    >+225 01 23 45 67 89</a
                  >
                </p>
              </div>

              <div>
                <h3 class="font-semibold">Email</h3>
                <p class="text-sm text-gray-600">
                  <a
                    href="mailto:info@locationvoitures.ci"
                    class="text-blue-600"
                    >info@locationvoitures.ci</a
                  >
                </p>
              </div>

              <div>
                <h3 class="font-semibold">Horaires</h3>
                <p class="text-sm text-gray-600">Lun - Ven : 8:00 - 18:00</p>
              </div>
            </div>
          </div>

          <div class="mt-6 bg-blue-50 p-6 rounded-lg shadow">
            <h3 class="font-semibold mb-3">Suivez-nous</h3>
            <div class="flex space-x-3">
              <a class="text-blue-600">Facebook</a>
              <a class="text-blue-600">Instagram</a>
              <a class="text-blue-600">Twitter</a>
            </div>
          </div>
        </aside>

        <!-- Colonne droite : formulaire (2/3) -->
        <div class="lg:col-span-2">
          <div class="bg-blue-50 p-8 rounded-lg shadow">
            <h2 class="text-2xl font-bold mb-4">Envoyer un message</h2>

            <form
              @submit.prevent="submitForm"
              class="grid grid-cols-1 md:grid-cols-2 gap-4"
            >
              <div class="md:col-span-1">
                <label class="block text-sm font-medium mb-1" for="nom"
                  >Nom</label
                >
                <input
                  id="nom"
                  v-model="form.nom"
                  type="text"
                  required
                  class="w-full p-3 border rounded"
                  placeholder="Votre nom"
                />
              </div>

              <div class="md:col-span-1">
                <label class="block text-sm font-medium mb-1" for="email"
                  >Email</label
                >
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full p-3 border rounded"
                  placeholder="Votre email"
                />
              </div>

              <div class="md:col-span-1">
                <label class="block text-sm font-medium mb-1" for="phone"
                  >Téléphone</label
                >
                <input
                  id="phone"
                  v-model="form.phone"
                  type="tel"
                  class="w-full p-3 border rounded"
                  placeholder="Votre téléphone"
                />
              </div>

              <div class="md:col-span-1">
                <label class="block text-sm font-medium mb-1" for="sujet"
                  >Sujet</label
                >
                <input
                  id="sujet"
                  v-model="form.sujet"
                  type="text"
                  class="w-full p-3 border rounded"
                  placeholder="Sujet"
                />
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-1" for="message"
                  >Message</label
                >
                <textarea
                  id="message"
                  v-model="form.message"
                  rows="6"
                  required
                  class="w-full p-3 border rounded"
                  placeholder="Votre message"
                ></textarea>
              </div>

              <div class="md:col-span-2 text-right">
                <button type="submit" class="text-white bg-blue-500">
                  Envoyer
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: "PageContact",
  data() {
    return {
      form: {
        nom: "",
        email: "",
        phone: "",
        sujet: "",
        message: "",
      },
    };
  },
  methods: {
    submitForm() {
      // Gestionnaire de démonstration : remplacer par un appel API si nécessaire
      console.log("Contact form submitted", this.form);
      alert("Merci — votre message a été envoyé.");
      this.form = { nom: "", email: "", phone: "", sujet: "", message: "" };
    },
  },
};
</script>

<style scoped>
/* Ajustements mineurs de style pour améliorer les espacements */
.contact-page {
  background: transparent;
}
</style>
