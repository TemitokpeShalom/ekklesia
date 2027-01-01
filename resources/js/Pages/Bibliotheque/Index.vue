<script setup>
import { router } from '@inertiajs/vue3'
import { ref, reactive, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'

/**
 * v3 "Vitrail" (2026-09-09) : migration de ce module vers la coquille
 * partagee AppLayout, sans aucun changement fonctionnel.
 *
 * Corrige le 2026-09-12 (retour du ministere) : accessible a tout niveau
 * desormais (voir BibliothequeController), pas seulement au Ministere -
 * "Retour" (deja fourni par back-href ci-dessous) ramene donc au tableau
 * de bord du niveau consulte, pas forcement a la racine.
 *
 * Corrige le 2026-09-12 (retour du ministere, deuxieme passe) : "les
 * messages ne respectent pas l'ordre hierarchique... a l'interieur du
 * ministere" - la liste montre desormais TOUS les messages du ministere,
 * pas seulement ceux de l'entite consultee et ses descendants. Chaque
 * message affiche donc aussi son eglise/entite d'origine ET l'unite juste
 * au-dessus (ex. "Cellule Bethel · District Nord"), pour rester reperable
 * une fois les resultats etales sur tout le ministere.
 */
const props = defineProps({
    orgUnit: Object,
    messages: Array,
    search: String,
})

const query = ref(props.search)
const fEglise = ref('')
const fPred = ref('')
const ouverts = reactive({})

function submitSearch() {
    router.get(`/org-units/${props.orgUnit.id}/bibliotheque`, { q: query.value }, { preserveState: true })
}

const eglises = computed(() => [...new Map(props.messages.filter((m) => m.org_unit).map((m) => [m.org_unit.id, m.org_unit.name])).entries()].sort((a, b) => a[1].localeCompare(b[1], 'fr')))
const predicateurs = computed(() => [...new Set(props.messages.map((m) => m.speaker).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'fr')))
const liste = computed(() => props.messages.filter((m) => (!fEglise.value || m.org_unit?.id === fEglise.value) && (!fPred.value || m.speaker === fPred.value)))

function formatDate(value) {
    return new Date(value).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}
function extrait(t) { return t.length > 220 ? t.slice(0, 220).trimEnd() + '…' : t }
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="`/org-units/${orgUnit.id}`">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold flex items-center gap-2">
                    <span class="inline-block w-6 h-px bg-gold-soft/60"></span>
                    Bibliothèque
                </p>
                <h1 class="font-serif text-5xl font-bold text-graphite mt-2">Bibliothèque des messages</h1>
                <p class="text-sm text-graphite/70 mt-2 max-w-2xl">Tous les messages prêchés dans les églises du ministère, alimentés automatiquement par le module Cultes. Rien à saisir ici.</p>
            </div>
        </template>

        <div class="space-y-6">
            <form @submit.prevent="submitSearch" class="flex flex-wrap items-center gap-2">
                <input v-model="query" type="search" placeholder="Rechercher un thème, un verset, un prédicateur…"
                    class="flex-1 min-w-[220px] bg-graphite/5 border border-graphite/15 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gold/50" />
                <select v-if="eglises.length > 1" v-model="fEglise" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2.5 text-sm">
                    <option value="">Toutes les églises</option>
                    <option v-for="[id, nom] in eglises" :key="id" :value="id">{{ nom }}</option>
                </select>
                <select v-if="predicateurs.length > 1" v-model="fPred" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2.5 text-sm">
                    <option value="">Tous les prédicateurs</option>
                    <option v-for="p in predicateurs" :key="p" :value="p">{{ p }}</option>
                </select>
                <button type="submit" class="bg-gradient-to-r from-azure to-azure-dark text-white rounded-xl px-5 py-2.5 text-sm font-semibold">Rechercher</button>
                <span class="text-sm text-graphite/60">{{ liste.length }} message(s)</span>
            </form>

            <div v-if="!messages.length" class="glass-panel rounded-3xl px-8 py-14 text-center">
                <p class="text-sm font-medium text-graphite/80">Aucun message pour l'instant</p>
                <p class="mt-1 text-sm text-graphite/62">Enregistrez un culte avec son thème et ses versets : il apparaîtra ici pour tout le ministère.</p>
            </div>
            <div v-else-if="!liste.length" class="glass-panel rounded-3xl px-8 py-14 text-center text-sm text-graphite/70">Aucun résultat. Essayez un autre mot ou retirez les filtres.</div>

            <div v-else class="biblio">
                <article v-for="m in liste" :key="m.id" class="message glass-panel" @click="ouverts[m.id] = !ouverts[m.id]">
                    <div class="message-tete">
                        <span class="message-date">{{ formatDate(m.service_date) }}</span>
                        <span v-if="m.org_unit" class="pastille">{{ m.org_unit.name }}</span>
                    </div>
                    <h3 class="message-theme">{{ m.title }}</h3>
                    <div v-if="m.key_verses" class="message-versets">{{ m.key_verses }}</div>
                    <div v-if="m.speaker" class="message-predicateur">Prédicateur : <b>{{ m.speaker }}</b></div>
                    <p v-if="m.notes" class="message-texte">{{ ouverts[m.id] ? m.notes : extrait(m.notes) }}</p>
                    <div v-if="m.notes && m.notes.length > 220" class="message-pied">{{ ouverts[m.id] ? 'Réduire' : 'Lire la suite' }}</div>
                </article>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.biblio { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; align-items: start; }
.message { cursor: pointer; display: flex; flex-direction: column; gap: 6px; padding: 18px; border-radius: 16px; border-top: 4px solid #6e1f35; transition: box-shadow .2s; }
.message:hover { box-shadow: 0 4px 14px rgba(0, 0, 0, .08); }
.message-tete { display: flex; justify-content: space-between; gap: 8px; align-items: center; flex-wrap: wrap; font-size: .85rem; }
.message-date { color: #6b625c; text-transform: capitalize; }
.pastille { background: #e6ecf8; color: #003080; border-radius: 999px; padding: 2px 10px; font-size: .78rem; font-weight: 600; }
.message-theme { margin: 4px 0 0; font-family: 'Fraunces', Georgia, serif; font-size: 1.15rem; line-height: 1.3; color: #6e1f35; font-weight: 600; }
.message-versets { font-style: italic; color: #003080; background: #eef2fa; border-left: 3px solid #003080; padding: 6px 10px; border-radius: 4px; font-size: .92rem; }
.message-predicateur { font-size: .9rem; }
.message-texte { white-space: pre-line; margin: 4px 0 0; font-size: .93rem; line-height: 1.5; }
.message-pied { margin-top: auto; padding-top: 8px; font-size: .82rem; border-top: 1px solid #f0e9df; color: #6b625c; }
</style>
