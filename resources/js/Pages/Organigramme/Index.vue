<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import DocumentHeader from '@/Components/DocumentHeader.vue'
import OrgChartNode from '@/Components/OrgChartNode.vue'

const props = defineProps({ orgUnit: Object, rootId: String, nodes: Array, header: Object })

const vue = ref(props.nodes.length > 1 ? 'reel' : 'principe')
const format = ref('A3')
const sens = ref('landscape')
const sheet = ref(null)

const NOMS = ['Ministère', 'Continent', 'Pays', 'Région', 'District', 'Église locale', 'Cellule']

// ---- structure réelle ----
const reel = computed(() => {
    const by = new Map(props.nodes.map((n) => [n.id, { ...n, children: [] }]))
    let root = null
    for (const n of by.values()) {
        if (n.id === props.rootId) root = n
        else by.get(n.parent_id)?.children.push(n)
    }
    return root
})

// ---- schéma de principe (exemples, rien n'est enregistré) ----
let uid = 0
const n = (rank, name, children = []) => ({ id: 'p' + ++uid, rank, name, label: NOMS[rank], children })
const etc = (rank) => ({ id: 'p' + ++uid, rank, name: 'etc.', etc: true, children: [] })
const regionsDe = () => [n(3, 'Région 1', [n(4, 'District 1', [n(5, 'Église locale 1', [n(6, 'Cellule de prière 1'), n(6, 'Cellule de prière 2'), etc(6)]), n(5, 'Église locale 2', [etc(6)]), etc(5)]), n(4, 'District 2', [etc(5)]), etc(4)]), n(3, 'Région 2', [etc(4)]), etc(3)]
const principe = computed(() => {
    uid = 0
    return n(0, 'Ministère', [
        n(1, 'Afrique', [n(2, 'Bénin', regionsDe()), n(2, 'Nigeria', [etc(3)]), n(2, "Côte d'Ivoire", [etc(3)]), etc(2)]),
        n(1, 'Europe', [n(2, 'Pays 1', [etc(3)]), n(2, 'Pays 2', [etc(3)]), etc(2)]),
        n(1, 'Amérique', [n(2, 'Pays 1', [etc(3)]), n(2, 'Pays 2', [etc(3)]), etc(2)]),
        etc(1),
    ])
})

const racine = computed(() => (vue.value === 'reel' ? reel.value : principe.value))

// Choisit le niveau à partir duquel la liste "pend" pour que la largeur reste raisonnable.
function colonnes(node, r) {
    if (node.rank >= r || !node.children?.length) return 1
    return node.children.reduce((s, c) => s + colonnes(c, r), 0)
}
const hangRank = computed(() => {
    const max = format.value === 'A3' && sens.value === 'landscape' ? 13 : 9
    const depart = (racine.value?.rank ?? 0) + 2
    for (let r = 7; r > depart; r--) if (colonnes(racine.value, r) <= max) return r
    return depart
})

const totaux = computed(() => {
    const t = {}
    for (const x of props.nodes) t[x.rank] = (t[x.rank] || 0) + 1
    return t
})

// ---- impression : format choisi + ajustement automatique à la largeur ----
let styleEl = null
const mm = { A3: [420, 297], A4: [297, 210] }
function appliquerFormat() {
    if (!styleEl) { styleEl = document.createElement('style'); document.head.appendChild(styleEl) }
    styleEl.textContent = `@media print { @page { size: ${format.value} ${sens.value}; margin: 8mm; } }`
}
function avantImpression() {
    const el = sheet.value
    if (!el) return
    el.style.zoom = 1
    const [a, b] = mm[format.value]
    const largeur = ((sens.value === 'landscape' ? a : b) - 16) / 25.4 * 96
    const contenu = el.scrollWidth
    el.style.zoom = contenu > largeur ? (largeur / contenu).toFixed(3) : 1
}
function apresImpression() { if (sheet.value) sheet.value.style.zoom = 1 }
function imprimer() {
    appliquerFormat()
    const avant = document.title
    document.title = 'Organigramme-' + (props.header.ministry?.name || '').replace(/[^A-Za-z0-9]+/g, '-')
    avantImpression()
    window.print()
    document.title = avant
}
onMounted(() => { appliquerFormat(); window.addEventListener('beforeprint', avantImpression); window.addEventListener('afterprint', apresImpression) })
onBeforeUnmount(() => { window.removeEventListener('beforeprint', avantImpression); window.removeEventListener('afterprint', apresImpression); styleEl?.remove() })
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="`/org-units/${orgUnit.id}`">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold">{{ orgUnit.name }}</p>
                <h1 class="font-serif text-4xl md:text-5xl font-bold text-graphite mt-2">Organigramme</h1>
                <p class="text-sm text-graphite/70 mt-2 max-w-2xl">La structure du ministère, de la tête jusqu'aux cellules. Vous pouvez l'imprimer, l'enregistrer en PDF et l'envoyer pour expliquer l'organisation.</p>
            </div>
        </template>

        <div class="pas-imprimer flex flex-wrap items-center gap-2 mb-4">
            <div class="inline-flex rounded-xl overflow-hidden border border-graphite/15">
                <button type="button" class="px-4 py-2 text-sm" :class="vue === 'reel' ? 'bg-azure text-white' : 'bg-graphite/5'" @click="vue = 'reel'">Ma structure</button>
                <button type="button" class="px-4 py-2 text-sm" :class="vue === 'principe' ? 'bg-azure text-white' : 'bg-graphite/5'" @click="vue = 'principe'">Schéma de principe</button>
            </div>
            <select v-model="format" @change="appliquerFormat" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2 text-sm"><option value="A3">A3</option><option value="A4">A4</option></select>
            <select v-model="sens" @change="appliquerFormat" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2 text-sm"><option value="landscape">Paysage</option><option value="portrait">Portrait</option></select>
            <button type="button" class="ml-auto px-4 py-2 rounded-xl bg-gradient-to-r from-azure to-azure-dark text-white text-sm font-semibold" @click="imprimer">Imprimer / Enregistrer en PDF</button>
        </div>
        <p v-if="vue === 'reel' && nodes.length <= 1" class="pas-imprimer mb-3 text-sm text-graphite/70">Aucune unité n'est encore enregistrée sous celle-ci : voyez le « Schéma de principe ».</p>

        <div class="doc-rapports orgchart-wrap">
            <div ref="sheet" class="rp-feuille orgchart-sheet">
                <DocumentHeader :header="header" compact />
                <h1 class="fm-titre">{{ vue === 'reel' ? 'ORGANIGRAMME DU MINISTÈRE' : "ORGANIGRAMME : SCHÉMA DE PRINCIPE" }}</h1>
                <p v-if="vue === 'principe'" class="oc-note">Exemple : trois continents, quelques pays, puis région, district, église locale et cellule de prière. « etc. » signifie que la suite se répète de la même façon.</p>
                <div class="oc-legend">
                    <span v-for="(nom, r) in NOMS" :key="r"><i :class="'oc-r' + r"></i>{{ nom }}<b v-if="vue === 'reel' && totaux[r]"> ({{ totaux[r] }})</b></span>
                </div>
                <div v-if="racine" class="oc-scroll">
                    <ul class="oc-row oc-root"><OrgChartNode :node="racine" :hang-rank="hangRank" /></ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style>
.orgchart-sheet { max-width: none !important; width: max-content; min-width: 100%; }
.oc-scroll { overflow: visible; padding: 8px 0 16px; }
.oc-note { text-align: center; font-size: .85rem; color: #6b625c; margin: 0 0 8px; }
.oc-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; justify-content: center; font-size: .78rem; margin: 6px 0 14px; }
.oc-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
.oc-row, .oc-col { list-style: none; margin: 0; padding: 0; }
.oc-row { display: flex; justify-content: center; padding-top: 18px; position: relative; }
.oc-root { padding-top: 0; }
.oc-row > .oc-item { position: relative; padding: 18px 6px 0; text-align: center; }
.oc-root > .oc-item { padding-top: 0; }
.oc-row > .oc-item::before, .oc-row > .oc-item::after { content: ''; position: absolute; top: 0; right: 50%; width: 50%; height: 18px; border-top: 2px solid #b9b0a6; }
.oc-row > .oc-item::after { right: auto; left: 50%; border-left: 2px solid #b9b0a6; }
.oc-row > .oc-item:only-child::before, .oc-row > .oc-item:only-child::after { display: none; }
.oc-row > .oc-item:only-child { padding-top: 0; }
.oc-row > .oc-item:first-child::before, .oc-row > .oc-item:last-child::after { border: 0 none; }
.oc-row > .oc-item:last-child::before { border-right: 2px solid #b9b0a6; border-radius: 0 6px 0 0; }
.oc-row > .oc-item:first-child::after { border-radius: 6px 0 0 0; }
.oc-root > .oc-item::before, .oc-root > .oc-item::after { display: none; }
.oc-item > .oc-row::before { content: ''; position: absolute; top: 0; left: 50%; height: 18px; border-left: 2px solid #b9b0a6; }
.oc-item > .oc-col::before { display: none; }
.oc-node { display: inline-block; min-width: 96px; max-width: 170px; padding: 7px 10px; border-radius: 10px; color: #fff; font-weight: 700; font-size: .82rem; line-height: 1.25; box-shadow: 0 1px 3px rgba(0,0,0,.18); }
.oc-node small { display: block; font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; opacity: .85; }
.oc-small { min-width: 0; max-width: none; text-align: left; font-size: .76rem; padding: 4px 9px; }
.oc-etc { background: transparent !important; color: #6b625c; border: 1.5px dashed #b9b0a6; box-shadow: none; font-weight: 600; min-width: 56px; }
.oc-r0, .oc-legend .oc-r0 { background: #6e1f35; }
.oc-r1, .oc-legend .oc-r1 { background: #b4762a; }
.oc-r2, .oc-legend .oc-r2 { background: #003080; }
.oc-r3, .oc-legend .oc-r3 { background: #2f6b4f; }
.oc-r4, .oc-legend .oc-r4 { background: #6a4c93; }
.oc-r5, .oc-legend .oc-r5 { background: #0f766e; }
.oc-r6, .oc-legend .oc-r6 { background: #6b625c; }
/* Listes qui "pendent" sous un noeud */
.oc-hang { position: relative; }
.oc-row > .oc-hang { text-align: left; }
.oc-col { margin: 2px 0 0 14px; padding-left: 14px; border-left: 2px solid #b9b0a6; }
.oc-col > .oc-item { position: relative; padding: 4px 0 0; text-align: left; }
.oc-col > .oc-item::before { content: ''; position: absolute; left: -14px; top: 17px; width: 12px; border-top: 2px solid #b9b0a6; }
.oc-col > .oc-item:last-child { background: none; }
@media print {
    .orgchart-sheet { box-shadow: none !important; }
    .oc-node { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
