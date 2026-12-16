<template>
  <label class="form-field" :class="{ 'has-error': erreur }">
    <span>{{ libelle }}</span>
    <div class="form-password">
      <input :id="id" :value="modelValue" :type="visible ? 'text' : 'password'" :autocomplete="autocomplete" required
        :aria-invalid="Boolean(erreur)" :aria-describedby="erreur ? `${id}-erreur` : force ? `${id}-force` : undefined"
        @input="$emit('update:modelValue', $event.target.value)" />
      <button type="button" :aria-label="visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="visible = !visible">{{ visible ? "Masquer" : "Afficher" }}</button>
    </div>
    <template v-if="force && modelValue">
      <div class="password-meter" :data-level="niveau" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
      <span :id="`${id}-force`" class="form-field__hint">{{ conseil }}</span>
    </template>
    <span v-if="erreur" :id="`${id}-erreur`" class="form-field__error" role="alert">{{ erreur }}</span>
  </label>
</template>

<script setup>
import { computed, ref, useId } from "vue";

const props = defineProps({
  modelValue: { type: String, default: "" },
  libelle: { type: String, default: "Mot de passe" },
  autocomplete: { type: String, default: "current-password" },
  erreur: { type: String, default: "" },
  force: { type: Boolean, default: false }, // affiche la jauge (création de mot de passe)
});
defineEmits(["update:modelValue"]);

const id = useId();
const visible = ref(false);

const niveau = computed(() => {
  const m = props.modelValue;
  let n = 0;
  if (m.length >= 8) n++;
  if (/[a-z]/i.test(m) && /\d/.test(m)) n++;
  if (/[A-Z]/.test(m) && /[a-z]/.test(m)) n++;
  if (/[^a-z0-9]/i.test(m) || m.length >= 12) n++;
  return Math.max(1, n);
});
const conseil = computed(() => {
  if (props.modelValue.length < 8) return "Au moins 8 caractères, avec des lettres et des chiffres.";
  if (!(/[a-z]/i.test(props.modelValue) && /\d/.test(props.modelValue))) return "Ajoutez des lettres et des chiffres.";
  return ["", "Faible", "Correct", "Bon", "Excellent"][niveau.value];
});
</script>
