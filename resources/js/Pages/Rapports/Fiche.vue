<script setup>
import { computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import RapportShell from '@/Components/RapportShell.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'
import DocBar from '@/Components/DocBar.vue'
import { nb, moisLong, dateCourte, dateLongue, deuxChiffres } from '@/lib/rapports'

const props = defineProps({
    orgUnit: Object, month: String, header: Object, fiche: Object, revivalWeek: Number, revivalLabel: String,
    note: Object, sentAuto: Number, sentWords: String, currency: String, canManage: Boolean,
})
const base = `/org-units/${props.orgUnit.id}`
const form = useForm({
    month: props.month,
    revival_week: props.revivalWeek,
    sent_amount: props.note.sent_amount ?? '',
    remarks: props.note.remarks ?? '',
    pastor_problems: props.note.pastor_problems ?? '',
})
const envoye = computed(() => (form.sent_amount === '' || form.sent_amount === null) ? props.sentAuto : Number(form.sent_amount))
function save() { form.transform((d) => ({ ...d, sent_amount: d.sent_amount === '' ? null : d.sent_amount })).post(`${base}/rapports/fiche-mensuelle`, { preserveScroll: true }) }
function changeWeek(v) { form.revival_week = Number(v); save() }
const c = computed(() => props.fiche)
</script>

<template>
    <RapportShell :org-unit="orgUnit" titre="Rapport simplifié" sous-titre="Fiche de rapport mensuel au format du ministère, calculée à partir des cultes, effectifs et finances.">
        <DocBar :month="month" :url="`${base}/rapports/fiche-mensuelle`" titre="Rapport simplifié" :eglise="orgUnit.name">
            <label v-if="canManage" class="flex items-center gap-2 text-sm font-semibold">Semaine de réveil :
                <select :value="form.revival_week" @change="changeWeek($event.target.value)" class="bg-graphite/5 border border-graphite/15 rounded-xl px-2 py-2 text-sm">
                    <option v-for="n in c.nbSemaines" :key="n" :value="n">Semaine {{ n }}{{ n === c.nbSemaines ? ' (dernière)' : '' }}</option>
                    <option :value="0">Pas de semaine de réveil ce mois</option>
                </select>
            </label>
            <button v-if="canManage" type="button" @click="save" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-graphite/10 hover:bg-graphite/15 text-sm font-semibold">Enregistrer les textes</button>
        </DocBar>

        <div class="rp-feuille fiche-ministere">
            <DocumentHeader :header="header" titre="Fiche de rapport mensuel / Églises locales" />
            <table class="fm-table">
                <thead>
                    <tr><th rowspan="2">DATES</th><th colspan="3">PRÉSENCES</th><th colspan="5" class="fm-mois">MOIS DE <b>{{ moisLong(month) }}</b></th></tr>
                    <tr><th>ENFANTS</th><th>ADULTES</th><th>BAPTISÉS</th><th>DÎMES</th><th>OFFRANDES</th><th>ACT. GRÂCE</th><th>DÉPENSES</th><th>SOLDES</th></tr>
                </thead>
                <tbody>
                    <tr><td colspan="8" class="fm-gauche">Solde de la caisse au {{ c.dateOuverture }}</td><td class="nb">{{ nb(c.ouverture) || '0' }}</td></tr>
                    <template v-for="s in c.semaines" :key="s.n">
                        <tr class="fm-semaine"><td colspan="9">{{ s.n === revivalWeek ? revivalLabel.toUpperCase() : 'SEMAINE ' + s.n }}</td></tr>
                        <tr v-if="!s.lignes.length"><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                        <tr v-for="l in s.lignes" :key="l.date">
                            <td>{{ dateCourte(l.date) }}</td>
                            <td class="c">{{ deuxChiffres(l.enfants) }}</td><td class="c">{{ deuxChiffres(l.adultes) }}</td><td class="c">{{ l.baptises ? deuxChiffres(l.baptises) : (l.enfants !== null ? '00' : '') }}</td>
                            <td class="nb">{{ nb(l.dimes) }}</td><td class="nb">{{ nb(l.offrandes) }}</td><td class="nb">{{ nb(l.ag) }}</td><td class="nb">{{ nb(l.depenses) }}</td>
                            <td class="nb"><b>{{ nb(l.solde) || '0' }}</b></td>
                        </tr>
                    </template>
                    <tr v-if="!c.semaines.length"><td colspan="9" class="muet c">Aucun culte ni opération enregistrés pour ce mois.</td></tr>
                </tbody>
                <tfoot>
                    <tr><td>TOTAUX</td><td></td><td></td><td class="c">{{ c.totaux.baptises ? deuxChiffres(c.totaux.baptises) : '' }}</td>
                        <td class="nb">{{ nb(c.totaux.dimes) }}</td><td class="nb">{{ nb(c.totaux.offrandes) }}</td><td class="nb">{{ nb(c.totaux.ag) }}</td><td class="nb">{{ nb(c.totaux.depenses) }}</td><td class="nb">{{ nb(c.solde) || '0' }}</td></tr>
                </tfoot>
            </table>

            <h3 class="fm-rubrique">Sommes totales envoyées</h3>
            <div v-if="canManage" class="pas-imprimer" style="display:flex;gap:8px;align-items:center;justify-content:center;margin-bottom:6px;flex-wrap:wrap">
                <input type="number" min="0" v-model="form.sent_amount" :placeholder="String(sentAuto)" style="width:160px;text-align:right;border:1px solid #ccc;border-radius:8px;padding:4px 8px" />
                <span class="muet" style="font-size:.85rem">Laissez vide pour le calcul automatique : quote-part reversée {{ nb(sentAuto) || '0' }} (les frais de retrait, {{ nb(c.frais) || '0' }}, restent dans les dépenses)</span>
            </div>
            <p class="fm-texte c">{{ sentWords }} ({{ nb(envoye) || '0' }}) francs CFA</p>

            <div class="fm-page2">
                <h3 class="fm-rubrique">Remarques et suggestions</h3>
                <textarea v-if="canManage" v-model="form.remarks" rows="3" class="pas-imprimer" style="width:100%;border:1px solid #ccc;border-radius:8px;padding:6px"></textarea>
                <p class="fm-texte" :class="{ 'seulement-impression': canManage }">{{ form.remarks || '—' }}</p>
                <h3 class="fm-rubrique">Problèmes personnels du pasteur / missionnaire</h3>
                <textarea v-if="canManage" v-model="form.pastor_problems" rows="3" class="pas-imprimer" style="width:100%;border:1px solid #ccc;border-radius:8px;padding:6px"></textarea>
                <p class="fm-texte" :class="{ 'seulement-impression': canManage }">{{ form.pastor_problems || '……………………………………………………………………………………………' }}</p>
                <h3 class="fm-rubrique">Motifs des dépenses</h3>
                <p v-if="!c.depensesMois.length" class="fm-texte c">Aucune dépense ce mois.</p>
                <ul class="fm-texte">
                    <li v-for="t in c.depensesMois" :key="t.id">{{ dateLongue(t.date) }} : {{ t.description || t.libelle }}{{ t.tiers ? ' (' + t.tiers + ')' : '' }}, {{ nb(t.montant) }} F <span class="fm-compte">[compte {{ t.code }} · {{ t.libelle }}]</span></li>
                </ul>
            </div>
        </div>
    </RapportShell>
</template>
