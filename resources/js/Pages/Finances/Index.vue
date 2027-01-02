<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'

/**
 * v3 "Vitrail" (2026-09-09) : migration de ce module vers la coquille
 * partagee AppLayout, sans aucun changement fonctionnel (memes props,
 * memes routes, meme logique) - seul l'habillage passe du blanc/ardoise
 * a la coquille sombre en verre depoli.
 *
 * Corrige le 2026-09-12 (retour du ministere, chantier "module Finances") :
 * boutons recolores en azur (comme tous les autres modules deja corriges) ;
 * "Rapport d'activités du mois" retire d'ici - ce rapport a deja sa propre
 * tuile independante sur le tableau de bord ("Rapport d'activités",
 * key: 'rapport'), ce lien-ci etait un doublon ; ajout du selecteur de
 * norme comptable ("il faut... choisir la norme comptable").
 */
const props = defineProps({
    orgUnit: Object,
    transactions: Array,
    month: String,
    totals: Object,
    currency: String,
    accountingStandardLabel: String,
    canManage: Boolean,
    accountingStandard: Object,
})

const standardMenuOpen = ref(false)
const standardForm = useForm({ standard: null })

function chooseStandard(code) {
    standardForm.standard = code
    standardForm.post(`/org-units/${props.orgUnit.id}/finances/norme-comptable`, {
        preserveScroll: true,
        onSuccess: () => { standardMenuOpen.value = false },
    })
}

function typeLabel(type) {
    return {
        dime: 'Dîme',
        offrande: 'Offrande',
        action_de_grace: 'Action de grâce',
        don: 'Don',
        autre_recette: 'Autre entrée',
        depense: 'Dépense',
    }[type] ?? type
}

function paymentMethodLabel(method) {
    return {
        especes: 'Espèces',
        cheque: 'Chèque',
        virement: 'Virement bancaire',
        mobile_money: 'Mobile Money',
        autre: 'Autre',
    }[method] ?? method
}

// Point 18 : la devise vient du pays de l'entite (via le controleur), plus
// jamais un "FCFA" fige quel que soit le pays reel du mouvement.
function formatAmount(value, currency) {
    return new Intl.NumberFormat('fr-FR').format(value) + ' ' + (currency || props.currency)
}

function formatDate(value) {
    return new Date(value).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

const nature = ref('')
const rows = computed(() => props.transactions.filter((t) => !nature.value || t.type === nature.value))
function shift(d) {
    const [y, m] = props.month.split('-').map(Number)
    const dt = new Date(y, m - 1 + d, 1)
    router.get(`/org-units/${props.orgUnit.id}/finances`, { mois: `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}` })
}
function changeMonth(event) {
    router.get(`/org-units/${props.orgUnit.id}/finances`, { mois: event.target.value })
}
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="`/org-units/${orgUnit.id}`">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold flex items-center gap-2">
                    <span class="inline-block w-6 h-px bg-gold-soft/60"></span>
                    Finances
                </p>
                <h1 class="font-serif text-4xl md:text-5xl font-bold text-graphite mt-2">Journal des finances</h1>
                <p class="text-sm text-graphite/70 mt-2 max-w-2xl">Dîmes, offrandes et dépenses, mois par mois. Les rapports se trouvent dans le module Rapports.</p>
            </div>
        </template>

        <div class="space-y-6">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="shift(-1)" aria-label="Mois précédent">‹</button>
                <input type="month" :value="month" @change="changeMonth" class="bg-graphite/5 border border-graphite/15 text-graphite rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gold/50" />
                <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="shift(1)" aria-label="Mois suivant">›</button>
                <select v-model="nature" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2 text-sm">
                    <option value="">Toutes les natures</option>
                    <option value="dime">Dîmes</option>
                    <option value="offrande">Offrandes</option>
                    <option value="action_de_grace">Actions de grâce</option>
                    <option value="don">Dons</option>
                    <option value="autre_recette">Autres entrées</option>
                    <option value="depense">Dépenses</option>
                </select>
                <Link :href="`/org-units/${orgUnit.id}/rapports`" class="ml-auto text-sm font-medium text-azure hover:underline">Rapports ›</Link>
                <Link v-if="canManage" :href="`/org-units/${orgUnit.id}/finances/nouveau`"
                    class="inline-flex items-center gap-1.5 bg-gradient-to-r from-azure to-azure-dark text-white rounded-xl px-5 py-2.5 text-sm font-semibold">
                    + Nouvelle opération
                </Link>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="glass-panel rounded-2xl p-4"><p class="text-xs font-semibold uppercase tracking-widest text-graphite/60">Solde d'ouverture</p><p class="mt-2 text-xl font-serif text-graphite">{{ formatAmount(totals.ouverture) }}</p></div>
                <div class="glass-panel rounded-2xl p-4"><p class="text-xs font-semibold uppercase tracking-widest text-forest/90">Encaissements</p><p class="mt-2 text-xl font-serif text-forest">{{ formatAmount(totals.encaissements) }}</p></div>
                <div class="glass-panel rounded-2xl p-4"><p class="text-xs font-semibold uppercase tracking-widest text-sanctuary-light">Dépenses</p><p class="mt-2 text-xl font-serif text-sanctuary-light">{{ formatAmount(totals.decaissements) }}</p></div>
                <div class="glass-panel rounded-2xl p-4"><p class="text-xs font-semibold uppercase tracking-widest text-graphite/60">Solde de clôture</p><p class="mt-2 text-xl font-serif text-graphite">{{ formatAmount(totals.cloture) }}</p></div>
            </div>

            <div class="glass-panel rounded-3xl p-5 overflow-x-auto">
                <p v-if="rows.length === 0" class="text-sm text-graphite/65">Aucune opération ce mois-ci. Ajoutez une dîme, une offrande ou une dépense pour commencer.</p>
                <table v-else class="w-full text-sm">
                    <thead><tr class="border-b border-graphite/10 text-left text-xs uppercase tracking-widest text-graphite/55">
                        <th class="py-2">Date</th><th>Nature</th><th>Détail</th><th class="text-right">Montant</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="t in rows" :key="t.id" class="border-b border-graphite/10 last:border-0">
                            <td class="py-2.5 whitespace-nowrap">{{ formatDate(t.transaction_date) }}</td>
                            <td>{{ typeLabel(t.type) }}<span v-if="t.account_label" class="block text-xs text-graphite/55">{{ t.account_label }}</span></td>
                            <td class="text-graphite/70">{{ [t.counterparty, t.description, paymentMethodLabel(t.payment_method)].filter(Boolean).join(' · ') }}</td>
                            <td :class="['text-right font-semibold whitespace-nowrap', t.nature === 'encaissement' ? 'text-forest' : 'text-sanctuary-light']">{{ t.nature === 'encaissement' ? '+' : '-' }}{{ formatAmount(t.amount, t.currency) }}</td>
                            <td class="text-right"><Link v-if="canManage" :href="`/org-units/${orgUnit.id}/finances/${t.id}/modifier`" class="text-azure text-sm">Modifier</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="canManage" class="relative text-xs text-graphite/55">
                <button type="button" @click="standardMenuOpen = !standardMenuOpen" class="underline">
                    Norme comptable : {{ accountingStandardLabel ?? 'aucune (universelle)' }}<span v-if="accountingStandard?.isOverride"> (forcée)</span> — modifier
                </button>
                <div v-if="standardMenuOpen" class="mt-2 w-80 rounded-2xl border border-graphite/10 bg-white shadow-card-hover py-2">
                    <button type="button" @click="chooseStandard(null)" class="w-full text-left block px-4 py-2 hover:bg-graphite/5">
                        <p class="text-sm font-medium text-graphite">Détection automatique</p><p class="text-xs text-graphite/60">Selon le pays de cette entité</p>
                    </button>
                    <button v-for="option in accountingStandard.available" :key="option.code" type="button" @click="chooseStandard(option.code)" class="w-full text-left block px-4 py-2 hover:bg-graphite/5">
                        <p class="text-sm font-medium text-graphite">{{ option.label }}</p>
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
