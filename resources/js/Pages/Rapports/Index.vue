<script setup>
import RapportShell from '@/Components/RapportShell.vue'

const props = defineProps({ orgUnit: Object, month: String, year: Number, header: Object, infoMissing: Boolean })

const base = `/org-units/${props.orgUnit.id}`
const tuiles = [
    { label: 'Rapport simplifié', desc: 'Fiche de rapport mensuel : présences, dîmes, offrandes, dépenses, soldes', href: `${base}/rapports/fiche-mensuelle`, icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
    { label: 'Rapport financier complet', desc: 'Modèle du ministère en 3 pages : décaissements, encaissements, trésorerie', href: `${base}/rapports/financier`, icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
    { label: 'Journal de caisse', desc: 'Recettes et dépenses en espèces, avec numéros de pièces', href: `${base}/rapports/journal-caisse`, icon: 'M4 6h16M4 10h16M4 14h16M4 18h16' },
    { label: 'Fiches de dépense', desc: 'Une fiche par dépense, deux par page', href: `${base}/rapports/fiches-depense`, icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2' },
    { label: "Rapport d'activités", desc: "Vie de l'église, chaque mois (validation et archivage)", href: `${base}/rapport-activites`, icon: 'M4 20V10m6 10V4m6 16v-7' },
    { label: "Rapport d'inventaire", desc: 'État des biens de l\'église', href: `${base}/inventaire-rapport`, icon: 'M3.5 8.5L12 4l8.5 4.5-8.5 4.5-8.5-4.5zM3.5 8.5v7L12 20l8.5-4.5v-7' },
]
</script>

<template>
    <RapportShell :org-unit="orgUnit" titre="Rapports" sous-titre="Tous les rapports de l'église, au format officiel du ministère. Ils se remplissent tout seuls à partir des cultes, effectifs et finances saisis.">
        <div v-if="infoMissing" class="mb-5 rounded-2xl border border-gold/40 bg-gold/10 px-4 py-3 text-sm text-graphite">
            L'en-tête de vos rapports n'est pas complet (département, ville…).
            <a :href="`${base}/informations-eglise`" class="underline font-semibold">Renseigner les informations de l'église</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <a v-for="t in tuiles" :key="t.label" :href="t.href"
                class="glass-panel rounded-3xl p-5 hover:shadow-lg transition block">
                <span class="inline-flex w-11 h-11 rounded-2xl bg-gradient-to-br from-gold to-gold-dark items-center justify-center text-white mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" :d="t.icon" /></svg>
                </span>
                <p class="font-serif text-xl font-bold text-graphite">{{ t.label }}</p>
                <p class="text-sm text-graphite/65 mt-1">{{ t.desc }}</p>
            </a>
        </div>
    </RapportShell>
</template>
