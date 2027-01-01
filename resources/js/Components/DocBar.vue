<script setup>
import { router } from '@inertiajs/vue3'
import { decalerMois, imprimer } from '@/lib/rapports'

/** Barre au-dessus d'un document : navigation par mois + bouton Imprimer. */
const props = defineProps({
    month: String,
    url: String,
    titre: String,
    eglise: String,
    noMonth: Boolean,
})
function go(m) { if (m) router.get(props.url, { mois: m }, { preserveScroll: true }) }
</script>

<template>
    <div class="pas-imprimer flex flex-wrap items-center gap-2 mb-4 max-w-[820px] mx-auto">
        <template v-if="!noMonth">
            <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="go(decalerMois(month, -1))" aria-label="Mois précédent">‹</button>
            <input type="month" :value="month" @change="go($event.target.value)" class="bg-graphite/5 border border-graphite/15 rounded-xl px-3 py-2 text-sm" />
            <button type="button" class="px-3 py-2 rounded-xl bg-graphite/5 hover:bg-graphite/10 text-sm" @click="go(decalerMois(month, 1))" aria-label="Mois suivant">›</button>
        </template>
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <slot />
            <button type="button" class="px-4 py-2 rounded-xl bg-gradient-to-r from-azure to-azure-dark text-white text-sm font-semibold" @click="imprimer(titre, month, eglise)">Imprimer / PDF</button>
        </div>
    </div>
</template>
