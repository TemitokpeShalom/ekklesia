<script setup>
import RapportShell from '@/Components/RapportShell.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'
import DocBar from '@/Components/DocBar.vue'
import { nb, montant, dateCourte } from '@/lib/rapports'

const props = defineProps({ orgUnit: Object, month: String, year: [String, Number], header: Object, fiches: Array })
const c = props.header.church || {}
</script>

<template>
    <RapportShell :org-unit="orgUnit" titre="Fiches de dépense" sous-titre="Une fiche par dépense. Les dépenses du même jour pour le même bénéficiaire sont réunies. Deux fiches par page à l'impression.">
        <DocBar :month="month" :url="`/org-units/${orgUnit.id}/rapports/fiches-depense`" titre="Fiches de depense" :eglise="orgUnit.name" />
        <div v-if="!fiches.length" class="glass-panel rounded-3xl p-6 text-sm text-graphite/70 max-w-[820px] mx-auto">Aucune dépense ce mois. Les fiches se créent toutes seules à partir des dépenses saisies dans Finances.</div>
        <div v-else class="fd-liste">
            <div v-for="f in fiches" :key="f.cle" class="rp-feuille fd">
                <DocumentHeader :header="header" compact />
                <p class="jc-lieu">Assemblée locale de : <b>{{ c.name }}</b> &nbsp;/ Région : <b>{{ c.region }}</b> &nbsp;/ District : <b>{{ c.district }}</b></p>
                <h3 class="rf-titre" style="font-size:1rem">Fiche de dépense N° <b>{{ f.numero }}</b>/{{ year }}</h3>
                <p class="fd-date">Date : <b>{{ dateCourte(f.date) }}</b></p>
                <div class="fd-champs">
                    <div>Fournisseurs/Prestataire : <b>{{ f.tiers }}</b></div>
                    <div>IFU : <span class="fd-trait"></span></div>
                    <div>Adresse : <span class="fd-trait"></span></div>
                    <div>N° CIP/Passeport/Pièce d'identité : <span class="fd-trait"></span> Délivré le : <span class="fd-trait court"></span></div>
                    <div>Objet de la dépense : <b>{{ f.objet }}</b></div>
                </div>
                <table class="rf">
                    <thead><tr><th style="width:9%">N° d'ordre</th><th>Libellés</th><th style="width:11%">Quantité</th><th style="width:16%">Prix unitaire</th><th style="width:18%">Montant en FCFA</th></tr></thead>
                    <tbody>
                        <tr v-for="(l, i) in f.lignes" :key="i"><td class="c">{{ String(i + 1).padStart(2, '0') }}</td><td>{{ l.libelle }}</td><td></td><td class="nb">{{ nb(l.montant) }}</td><td class="nb">{{ nb(l.montant) }}</td></tr>
                        <tr class="rf-total"><td colspan="4" style="text-align:center">TOTAL</td><td class="nb">{{ montant(f.total, '') }}</td></tr>
                    </tbody>
                </table>
                <p class="fd-lettres">Arrêté la présente fiche de dépense à la somme de (en toutes lettres) : <b>{{ f.lettres }}</b></p>
                <div class="fd-sign"><div><u>Le Bénéficiaire</u></div><div><u>Le Trésorier</u></div></div>
            </div>
        </div>
    </RapportShell>
</template>
