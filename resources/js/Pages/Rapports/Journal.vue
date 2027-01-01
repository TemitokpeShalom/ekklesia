<script setup>
import { computed } from 'vue'
import RapportShell from '@/Components/RapportShell.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'
import DocBar from '@/Components/DocBar.vue'
import { nb, montant, moisLong, dateCourte, veille } from '@/lib/rapports'

const props = defineProps({ orgUnit: Object, month: String, header: Object, journal: Object, currency: String })
const j = computed(() => props.journal)
const vides = computed(() => Math.max(0, 18 - j.value.lignes.length))
const c = computed(() => props.header.church || {})
</script>

<template>
    <RapportShell :org-unit="orgUnit" titre="Journal de caisse" sous-titre="Seules les opérations en espèces figurent ici. Les numéros de reçu (RE) et de fiche de dépense (FD) suivent l'ordre des dates dans l'année.">
        <DocBar :month="month" :url="`/org-units/${orgUnit.id}/rapports/journal-caisse`" titre="Journal de caisse" :eglise="orgUnit.name" />
        <div class="rp-feuille jc-page">
            <DocumentHeader :header="header" compact />
            <p class="jc-lieu">Assemblée locale de : <b>{{ c.name }}</b> &nbsp;/ Région : <b>{{ c.region }}</b> &nbsp;/ District : <b>{{ c.district }}</b></p>
            <h3 class="rf-titre" style="font-size:1.05rem">JOURNAL DE CAISSE DU MOIS DE <span style="text-transform:uppercase">{{ moisLong(month) }}</span></h3>
            <table class="rf jc">
                <thead><tr><th style="width:9%">Dates</th><th style="width:6%">N° d'ordre</th><th style="width:11%">N° pièce</th><th>Libellés</th><th style="width:12%">Recettes</th><th style="width:12%">Dépenses</th><th style="width:12%">Soldes</th><th style="width:9%">Code</th></tr></thead>
                <tbody>
                    <tr><td></td><td></td><td></td><td>Solde au <b>{{ veille(month) }}</b></td><td></td><td></td><td class="nb"><b>{{ montant(j.ouverture, '') }}</b></td><td></td></tr>
                    <tr v-for="l in j.lignes" :key="l.ordre"><td>{{ dateCourte(l.date) }}</td><td class="c">{{ l.ordre }}</td><td>{{ l.piece }}</td><td>{{ l.libelle }}</td><td class="nb">{{ nb(l.recette) }}</td><td class="nb">{{ nb(l.depense) }}</td><td class="nb">{{ montant(l.solde, '') }}</td><td class="cd">{{ l.code }}</td></tr>
                    <tr v-for="n in vides" :key="'v' + n" class="jc-vide"><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                    <tr class="rf-total"><td colspan="4">TOTAUX DU MOIS</td><td class="nb">{{ montant(j.totalRecettes, '') }}</td><td class="nb">{{ montant(j.totalDepenses, '') }}</td><td class="nb">{{ montant(j.solde, '') }}</td><td></td></tr>
                </tbody>
            </table>
        </div>
    </RapportShell>
</template>
