<script setup>
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'

const props = defineProps({ orgUnit: Object, info: Object, header: Object })
const form = useForm({ ...props.info })
function submit() { form.put(`/org-units/${props.orgUnit.id}/informations-eglise`, { preserveScroll: true }) }
const cls = 'w-full bg-graphite/5 border border-graphite/15 text-graphite rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gold/50'
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="`/org-units/${orgUnit.id}`">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold">Paramètres</p>
                <h1 class="font-serif text-4xl md:text-5xl font-bold text-graphite mt-2">Informations de l'église</h1>
                <p class="text-sm text-graphite/70 mt-2 max-w-2xl">À remplir une seule fois par le pasteur : ces informations alimentent l'en-tête de tous les rapports. La région, le district et le pasteur local viennent automatiquement de l'organisation.</p>
            </div>
        </template>
        <div class="max-w-2xl mx-auto space-y-6">
            <form @submit.prevent="submit" class="glass-panel rounded-3xl p-6 space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="block text-sm font-medium mb-1">Ville</label><input v-model="form.city" type="text" :class="cls" /></div>
                    <div><label class="block text-sm font-medium mb-1">Département</label><input v-model="form.department" type="text" :class="cls" /></div>
                </div>
                <div><label class="block text-sm font-medium mb-1">Adresse de l'église</label><input v-model="form.address" type="text" :class="cls" /></div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="block text-sm font-medium mb-1">Téléphone</label><input v-model="form.phone" type="text" :class="cls" /></div>
                    <div><label class="block text-sm font-medium mb-1">E-mail</label><input v-model="form.email" type="email" :class="cls" />
                        <p v-if="form.errors.email" class="text-sm text-rose-600 mt-1">{{ form.errors.email }}</p></div>
                </div>
                <div><label class="block text-sm font-medium mb-1">Intitulé de la semaine de réveil</label><input v-model="form.revival_label" type="text" :class="cls" />
                    <p class="text-xs text-graphite/55 mt-1">Affiché sur la fiche de rapport mensuel.</p></div>
                <button type="submit" :disabled="form.processing" class="w-full bg-gradient-to-r from-azure to-azure-dark text-white rounded-xl px-4 py-2.5 text-sm font-semibold">Enregistrer</button>
            </form>
            <div class="doc-rapports">
                <p class="text-xs uppercase tracking-widest text-graphite/55 mb-2">Aperçu de l'en-tête (avant enregistrement, rechargez pour voir les changements)</p>
                <div class="rp-feuille"><DocumentHeader :header="header" titre="Aperçu de l'en-tête" /></div>
            </div>
        </div>
    </AppLayout>
</template>
