<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <router-link to="/admin" class="mb-5 inline-flex min-h-10 items-center rounded-lg border border-brand-600 px-4 text-sm font-bold text-brand-700 hover:bg-brand-50">← Retour au dashboard</router-link>
    <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-brand-600">Relation client</p>
    <div class="mt-3 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 class="text-3xl font-black text-brand-900">Messages Contact</h1><p class="mt-2 text-sm text-blue-700">Consultez les messages et préparez les réponses Laravel.</p></div><span class="rounded-full bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700">{{ unreadCount }} non lu{{ unreadCount > 1 ? 's' : '' }}</span></div>
    <div class="mt-8 grid gap-5 lg:grid-cols-[0.85fr_1.15fr]"><section class="space-y-3"><button v-for="message in messages" :key="message.id" class="w-full rounded-2xl border p-5 text-left shadow-sm transition" :class="selected?.id === message.id ? 'border-brand-600 bg-brand-50 shadow-blue-100' : 'border-blue-100 bg-white hover:border-blue-300'" @click="selectMessage(message)"><div class="flex items-start justify-between gap-3"><strong class="text-sm text-brand-900">{{ message.nom }}</strong><span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :class="message.repondu ? 'bg-brand-50 text-brand-700' : 'bg-blue-100 text-blue-700'">{{ message.repondu ? 'Répondu' : 'Nouveau' }}</span></div><span class="mt-2 block text-xs font-bold text-brand-600">{{ message.sujet }}</span><p class="mt-2 line-clamp-2 text-xs leading-5 text-blue-700">{{ message.message }}</p><span class="mt-3 block text-[11px] text-blue-500">{{ message.created_at }}</span></button></section><section v-if="selected" class="rounded-2xl border border-blue-100 bg-white p-6 shadow-lg shadow-blue-100 sm:p-8"><div class="flex items-start justify-between gap-4"><div><p class="text-xs font-extrabold uppercase tracking-wide text-brand-600">Message sélectionné</p><h2 class="mt-2 text-2xl font-black text-brand-900">{{ selected.sujet }}</h2><p class="mt-2 text-sm text-blue-700">{{ selected.nom }} · {{ selected.email }} · {{ selected.phone }}</p></div><span class="rounded-full bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700">{{ selected.repondu ? 'Répondu' : 'À traiter' }}</span></div><div class="mt-7 rounded-xl bg-brand-50 p-5 text-sm leading-7 text-blue-900">{{ selected.message }}</div><div class="mt-7 border-t border-blue-100 pt-6"><label class="grid gap-2"><span class="text-sm font-bold text-brand-900">Réponse préparée</span><textarea v-model="reply" rows="6" placeholder="Écrivez votre réponse pour le client..." class="w-full rounded-lg border border-blue-200 px-4 py-3 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea></label><div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-blue-600">En mode démo, la réponse est marquée comme préparée. Laravel l'enverra réellement par email.</p><button class="min-h-12 rounded-lg bg-brand-600 px-5 text-sm font-extrabold text-white hover:bg-brand-700" @click="replyToMessage">Marquer comme répondu →</button></div></div></section><section v-else class="rounded-2xl border border-blue-100 bg-white p-10 text-center text-blue-700 shadow-sm">Sélectionnez un message pour voir ses détails.</section></div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useAdminStore } from "../../magasins/useAdminStore";

const store = useAdminStore();
const selected = ref(null);
const reply = ref("");

onMounted(async () => { await store.fetchMessages(); if (store.messages.length) selectMessage(store.messages[0]); });
const messages = computed(() => store.messages || []);
const unreadCount = computed(() => messages.value.filter((message) => !message.repondu).length);
function selectMessage(message) { selected.value = message; reply.value = ""; }
function replyToMessage() { if (!selected.value || !reply.value.trim()) return; store.markMessageReplied(selected.value.id); selected.value = { ...selected.value, repondu: true, statut: "Répondu" }; reply.value = ""; }
</script>
