<script setup>
/**
 * Un noeud de l'organigramme. Tant que le rang est inferieur a `hangRank`,
 * les enfants sont poses cote a cote (arbre horizontal). A partir de
 * `hangRank`, ils "pendent" en liste verticale sous leur parent, ce qui
 * garde la page lisible meme avec des centaines d'eglises et de cellules.
 */
defineProps({ node: Object, hangRank: Number })
</script>

<template>
    <li v-if="node.rank < hangRank" class="oc-item">
        <div class="oc-node" :class="node.etc ? 'oc-etc' : 'oc-r' + node.rank">
            <small v-if="node.label && !node.etc">{{ node.label }}</small>{{ node.name }}
        </div>
        <ul v-if="node.children?.length" class="oc-row">
            <OrgChartNode v-for="c in node.children" :key="c.id" :node="c" :hang-rank="hangRank" />
        </ul>
    </li>
    <li v-else class="oc-item oc-hang">
        <div class="oc-node oc-small" :class="node.etc ? 'oc-etc' : 'oc-r' + node.rank">
            <small v-if="node.label && !node.etc">{{ node.label }}</small>{{ node.name }}
        </div>
        <ul v-if="node.children?.length" class="oc-col">
            <OrgChartNode v-for="c in node.children" :key="c.id" :node="c" :hang-rank="hangRank" />
        </ul>
    </li>
</template>
