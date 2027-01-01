<script setup>
import { useForm, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { decalerMois, moisLong, dateLongue } from '@/lib/rapports'

const props = defineProps({ orgUnit: Object, month: String, rows: Array, totals: Object, canManage: Boolean })
const base = `/org-units/${props.orgUnit.id}/effectifs`
const editing = ref(null)
const today = new Date().toISOString().slice(0, 10)
const form = useForm({ service_date: today, adults: '', children: '', baptized: '' })

function go(m) { if (m) router.get(base, { mois: m }, { preserveScroll: true }) }
function reset() { editing.value = null; form.reset(); form.service_date = today; form.clearErrors() }
function edit(r) {
    editing.value = r.id
    form.service_date = r.date; form.adults = r.adults; form.children = r.children; form.baptized = r.baptized
    window.scrollTo({ top: 0, behavior: 'smooth' })
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: reset }
    if (editing.value) form.put(`${base}/${editing.value}`, opts)
    else form.post(base, opts)
}
function remove(r) {
    if (confirm('Supprimer cet effectif ?')) router.delete(`${base}/${r.id}`, { preserveScroll: true })
}
const cls = 'w-full bg-graphite/5 border border-graphite/15 text-graphite rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gold/50'
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="`/org-units/${orgUnit.id}`">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold">Effectifs</p>
                <h1 class="font-serif text-4xl md:text-5xl font-bold text-graphite mt-2 capitalize">{{ moisLong(month) }}</h1>
                <p class="text-sm text-graphite/70 mt-2 max-w-2xl">Présences à chaque culte : adultes, enfants, baptisés. Ils alimentent le rapport mensuel.</p>
            </div>
        </template>
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex items-center gap-2">
                <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="go(decalerMois(month, -1))">‹</button>
                <input type="month" :value="month" @change="go($event.target.value)" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2 text-sm" />
                <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="go(decalerMois(month, 1))">›</button>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="glass-panel rounded-2xl p-4 text-center"><p class="text-xs uppercase tracking-widest text-graphite/55">Cultes</p><p class="font-serif text-3xl text-sanctuary">{{ totals.count }}</p></div>
                <div class="glass-panel rounded-2xl p-4 text-center"><p class="text-xs uppercase tracking-widest text-graphite/55">Moyenne</p><p class="font-serif text-3xl text-sanctuary">{{ totals.average }}</p><p class="text-xs text-graphite/55">personnes / culte</p></div>
                <div class="glass-panel rounded-2xl p-4 text-center"><p class="text-xs uppercase tracking-widest text-graphite/55">Adultes</p><p class="font-serif text-3xl text-sanctuary">{{ totals.adults }}</p></div>
                <div class="glass-panel rounded-2xl p-4 text-center"><p class="text-xs uppercase tracking-widest text-graphite/55">Baptisés</p><p class="font-serif text-3xl text-sanctuary">{{ totals.baptized }}</p></div>
            </div>

            <form v-if="canManage" @submit.prevent="submit" class="glass-panel rounded-3xl p-5">
                <h2 class="text-lg font-bold text-azure uppercase tracking-widest mb-3">{{ editing ? 'Modifier un effectif' : 'Saisir un effectif' }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="col-span-2 md:col-span-1"><label class="block text-sm font-medium mb-1">Date</label><input v-model="form.service_date" type="date" required :class="cls" /></div>
                    <div><label class="block text-sm font-medium mb-1">Adultes</label><input v-model="form.adults" type="number" min="0" :class="cls" /></div>
                    <div><label class="block text-sm font-medium mb-1">Enfants</label><input v-model="form.children" type="number" min="0" :class="cls" /></div>
                    <div><label class="block text-sm font-medium mb-1">Baptisés</label><input v-model="form.baptized" type="number" min="0" :class="cls" /></div>
                </div>
                <p v-for="(e, k) in form.errors" :key="k" class="text-sm text-rose-600 mt-2">{{ e }}</p>
                <div class="flex gap-2 mt-4">
                    <button type="submit" :disabled="form.processing" class="bg-gradient-to-r from-azure to-azure-dark text-white rounded-xl px-5 py-2.5 text-sm font-semibold">{{ editing ? 'Enregistrer' : 'Ajouter' }}</button>
                    <button v-if="editing" type="button" @click="reset" class="bg-graphite/5 rounded-xl px-5 py-2.5 text-sm">Annuler</button>
                </div>
            </form>

            <div class="glass-panel rounded-3xl p-5 overflow-x-auto">
                <p v-if="!rows.length" class="text-sm text-graphite/62">Aucun effectif enregistré ce mois-ci.</p>
                <table v-else class="w-full text-sm">
                    <thead><tr class="border-b border-graphite/10 text-left text-xs uppercase tracking-widest text-graphite/55">
                        <th class="py-2">Date</th><th>Culte</th><th class="text-right">Adultes</th><th class="text-right">Enfants</th><th class="text-right">Baptisés</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="r in rows" :key="r.date" class="border-b border-graphite/10 last:border-0">
                            <td class="py-2 whitespace-nowrap">{{ dateLongue(r.date) }}</td>
                            <td>{{ r.label }}<span v-if="!r.editable" class="text-xs text-graphite/45"> (saisi avec le culte)</span></td>
                            <td class="text-right">{{ r.adults }}</td><td class="text-right">{{ r.children }}</td><td class="text-right">{{ r.baptized }}</td>
                            <td class="text-right whitespace-nowrap">
                                <template v-if="canManage && r.editable">
                                    <button type="button" class="text-azure text-sm mr-3" @click="edit(r)">Modifier</button>
                                    <button type="button" class="text-rose-600 text-sm" @click="remove(r)">Suppr.</button>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
