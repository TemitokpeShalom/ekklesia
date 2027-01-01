<script setup>
import { computed, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import RapportShell from '@/Components/RapportShell.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'
import DocBar from '@/Components/DocBar.vue'
import { nb, montant, moisLong, dateCourte, finDeMois } from '@/lib/rapports'

const props = defineProps({
    orgUnit: Object, month: String, header: Object, modele: Object, journal: Array, commitments: Array,
    validation: Object, currency: String, canManage: Boolean,
})
const base = `/org-units/${props.orgUnit.id}`
const m = computed(() => props.modele)
const verrou = computed(() => !!props.validation || !props.canManage)
const eng = reactive((props.commitments?.length ? props.commitments : [{ label: '', amount: '', remark: '' }]).map((l) => ({ ...l })))
const totalEng = computed(() => eng.reduce((s, l) => s + Number(l.amount || 0), 0))
function saveEng() { router.post(`${base}/rapports/financier/engagements`, { month: props.month, commitments: eng }, { preserveScroll: true }) }
function addEng() { eng.push({ label: '', amount: '', remark: '' }) }
function delEng(i) { eng.splice(i, 1); saveEng() }
function valider() { router.post(`${base}/finances-rapport/valider`, { month: props.month, from: 'rapports' }, { preserveScroll: true }) }
function deverrouiller() { router.post(`${base}/finances-rapport/deverrouiller`, { month: props.month, from: 'rapports' }, { preserveScroll: true }) }
const val = (v) => montant(v, '')
</script>

<template>
    <RapportShell :org-unit="orgUnit" titre="Rapport financier complet" sous-titre="Modèle du ministère en 3 pages, calculé à partir des opérations saisies dans Finances.">
        <DocBar :month="month" :url="`${base}/rapports/financier`" titre="Rapport financier" :eglise="orgUnit.name">
            <button v-if="canManage && !validation" type="button" @click="valider" class="px-4 py-2 rounded-xl bg-forest text-white text-sm font-semibold">Valider le mois</button>
            <button v-if="canManage && validation" type="button" @click="deverrouiller" class="px-4 py-2 rounded-xl bg-graphite/10 text-sm font-semibold">Déverrouiller</button>
        </DocBar>
        <div v-if="validation" class="pas-imprimer max-w-[820px] mx-auto mb-3 text-sm text-forest bg-forest/10 border border-forest/30 rounded-xl px-4 py-2.5">
            Validé le {{ new Date(validation.validated_at).toLocaleString('fr-FR') }}<span v-if="validation.validator_name"> par {{ validation.validator_name }}</span>.
        </div>

        <!-- Page 1 : décaissements -->
        <div class="rp-feuille rf-page">
            <DocumentHeader :header="header" titre="RAPPORT FINANCIER MENSUEL" :periode="moisLong(month)" libelle-periode="MOIS DE" />
            <h3 class="rf-titre">1- DÉCAISSEMENTS DU MOIS</h3>
            <table class="rf">
                <thead><tr><th style="width:14%">Code</th><th>Nature</th><th style="width:18%">Montant</th><th style="width:20%">Observations</th></tr></thead>
                <tbody>
                    <tr class="rf-bandeau"><td colspan="4">FONCTIONNEMENT DE L'ÉGLISE</td></tr>
                    <template v-for="c in m.charges" :key="c.code + c.titre">
                        <tr class="rf-groupe"><td>{{ c.code }}</td><td>{{ c.titre }}</td><td class="nb">{{ nb(c.total) }}</td><td></td></tr>
                        <tr v-for="(l, i) in c.lignes" :key="c.code + i"><td class="cd">{{ l.code }}</td><td>{{ l.nature }}</td><td class="nb">{{ nb(l.montant) }}</td><td class="ob">{{ l.obs }}</td></tr>
                    </template>
                    <tr class="rf-total"><td></td><td>TOTAL DES CHARGES (1)</td><td class="nb">{{ val(m.totalCharges) }}</td><td></td></tr>
                    <tr class="rf-bandeau"><td colspan="4">REVERSEMENT DES QUOTES PARTS AUX ORGANES</td></tr>
                    <tr v-for="l in m.reversements" :key="l.code"><td class="cd">{{ l.code }}</td><td>{{ l.nature }}</td><td class="nb">{{ nb(l.montant) }}</td><td class="ob">{{ l.obs }}</td></tr>
                    <tr class="rf-total"><td></td><td>TOTAL DES REVERSEMENTS (2)</td><td class="nb">{{ val(m.totalReversements) }}</td><td></td></tr>
                    <tr class="rf-bandeau"><td colspan="4">DÉPENSES D'INVESTISSEMENT DU MOIS*</td></tr>
                    <tr v-for="l in m.investissements" :key="l.code"><td class="cd">{{ l.code }}</td><td>{{ l.nature }}</td><td class="nb">{{ nb(l.montant) }}</td><td class="ob">{{ l.obs }}</td></tr>
                    <tr class="rf-total"><td></td><td>TOTAL DES INVESTISSEMENTS (3)</td><td class="nb">{{ val(m.totalInvestissements) }}</td><td></td></tr>
                    <tr class="rf-total rf-grand"><td colspan="2">TOTAL DES DÉCAISSEMENTS (1+2+3)</td><td class="nb">{{ val(m.totalDecaissements) }}</td><td></td></tr>
                </tbody>
            </table>
            <p class="rf-note">* Préciser, si possible, la nature des dépenses dans la colonne observation</p>
        </div>

        <!-- Page 2 : encaissements -->
        <div class="rp-feuille rf-page">
            <DocumentHeader :header="header" compact />
            <h3 class="rf-titre">2- ENCAISSEMENTS DU MOIS</h3>
            <table class="rf">
                <thead><tr><th style="width:14%">Code</th><th>Nature</th><th style="width:18%">Montant</th><th style="width:20%">Observations</th></tr></thead>
                <tbody>
                    <tr class="rf-bandeau"><td colspan="4">FONCTIONNEMENT DE L'ÉGLISE</td></tr>
                    <tr v-for="l in m.encaissements" :key="l.code + l.nature"><td class="cd">{{ l.code }}</td><td>{{ l.nature }}</td><td class="nb">{{ nb(l.montant) }}</td><td class="ob">{{ l.obs }}</td></tr>
                    <tr class="rf-total"><td></td><td>TOTAL DES ENCAISSEMENTS</td><td class="nb">{{ val(m.totalEncaissements) }}</td><td></td></tr>
                </tbody>
            </table>
            <table class="rf rf-solde">
                <tbody>
                    <tr><td>DIFFERENCE ENTRE ENCAISSEMENT ET DECAISSEMENT DU MOIS :</td><td class="nb">{{ val(m.difference) }}</td></tr>
                    <tr><td>REPORT SOLDE PERIODE PRECEDENTE</td><td class="nb">{{ val(m.report) }}</td></tr>
                    <tr><td>SOLDE FIN PERIODE</td><td class="nb">{{ val(m.solde) }}</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Page 3 : trésorerie, engagements, signatures -->
        <div class="rp-feuille rf-page rf-derniere">
            <DocumentHeader :header="header" compact />
            <h3 class="rf-titre">3 - SITUATION DE LA TRÉSORERIE</h3>
            <table class="rf rf-treso">
                <thead><tr><th>Situation de la trésorerie</th><th style="width:25%">Solde du début mois</th><th style="width:25%">Solde fin du mois</th></tr></thead>
                <tbody>
                    <tr v-for="c in m.tresorerie" :key="c.nom"><td>{{ c.nom }}</td><td class="nb">{{ nb(c.debut) }}</td><td class="nb">{{ nb(c.fin) }}</td></tr>
                    <tr class="rf-total"><td>Total</td><td class="nb">{{ val(m.tresorerieTotal.debut) }}</td><td class="nb">{{ val(m.tresorerieTotal.fin) }}</td></tr>
                </tbody>
            </table>
            <h3 class="rf-titre">4- DÉPENSES ET ENGAGEMENTS À PAYER</h3>
            <table class="rf">
                <thead><tr><th>Libellés</th><th style="width:20%">Montant</th><th style="width:28%">Observations</th><th class="pas-imprimer" style="width:6%"></th></tr></thead>
                <tbody>
                    <tr v-for="(l, i) in eng" :key="i">
                        <td><input class="rf-champ" type="text" v-model="l.label" :disabled="verrou" :placeholder="i === 0 ? 'RAS' : ''" @change="saveEng" /></td>
                        <td><input class="rf-champ nb" type="number" min="0" v-model="l.amount" :disabled="verrou" @change="saveEng" /></td>
                        <td><input class="rf-champ" type="text" v-model="l.remark" :disabled="verrou" @change="saveEng" /></td>
                        <td class="pas-imprimer"><button v-if="!verrou && eng.length > 1" type="button" style="color:#b42318" @click="delEng(i)">×</button></td>
                    </tr>
                    <tr class="rf-total"><td>Total</td><td class="nb">{{ totalEng ? val(totalEng) : '' }}</td><td></td><td class="pas-imprimer"></td></tr>
                </tbody>
            </table>
            <p v-if="!verrou" class="pas-imprimer" style="margin:6px 0 0"><button type="button" class="px-3 py-1.5 rounded-lg bg-graphite/10 text-sm" @click="addEng">+ Ajouter une ligne</button></p>
            <p v-if="!totalEng" class="rf-note imprimer-seul">RAS : rien à payer pour l'instant.</p>
            <p class="rf-fait">Fait à <b>{{ header.church?.city }}</b>, le <b>{{ finDeMois(month) }}</b></p>
            <div class="rf-signataires">
                <div><u>Le Pasteur</u><div class="rf-nom">{{ header.church?.pastor }}</div></div>
                <div><u>Le trésorier</u></div>
                <div><u>Le secrétaire</u></div>
            </div>
        </div>

        <div class="pas-imprimer rp-feuille">
            <h2>Détail des opérations du mois</h2>
            <table class="tableau" style="margin-top:8px;font-size:.88rem">
                <thead><tr><th>Date</th><th>Détail</th><th class="nb">Montant</th></tr></thead>
                <tbody>
                    <tr v-for="(l, i) in journal" :key="i"><td>{{ dateCourte(l.date) }}</td><td>{{ l.detail }}</td><td class="nb" :style="{ color: l.depense ? '#b42318' : '#2f6b4f' }">{{ l.depense ? '-' : '' }}{{ montant(l.montant, '') }}</td></tr>
                    <tr v-if="!journal.length"><td colspan="3" class="muet">Aucune opération ce mois.</td></tr>
                </tbody>
            </table>
        </div>
    </RapportShell>
</template>
