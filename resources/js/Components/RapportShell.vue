<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'

/** Coquille commune des pages Rapports : titre, retour, zone .doc-rapports. */
defineProps({ orgUnit: Object, titre: String, sousTitre: String, retour: String })
</script>

<template>
    <AppLayout :org-unit="orgUnit" :back-href="retour || `/org-units/${orgUnit.id}/rapports`" :back-label="retour ? undefined : 'Rapports'">
        <template #title>
            <div class="animate-[fadeInUp_0.5s_ease-out_both]">
                <p class="text-xs uppercase tracking-widest text-sanctuary/80 font-semibold flex items-center gap-2">
                    <span class="inline-block w-6 h-px bg-gold-soft/60"></span>
                    {{ orgUnit.name }}
                </p>
                <h1 class="font-serif text-4xl md:text-5xl font-bold text-graphite mt-2">{{ titre }}</h1>
                <p v-if="sousTitre" class="text-sm text-graphite/70 mt-2 max-w-2xl">{{ sousTitre }}</p>
            </div>
        </template>
        <div class="doc-rapports">
            <slot />
        </div>
    </AppLayout>
</template>
