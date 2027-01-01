<script setup>
/**
 * En-tête officiel des documents (repris de Mon Église, EnTeteDocument) :
 * nom du ministère, logos de part et d'autre, adresse / e-mail / téléphone,
 * titre, puis Région, District, Département, Église locale, Ville, Pasteur.
 */
defineProps({
    header: { type: Object, required: true },
    titre: String,
    periode: String,
    libellePeriode: { type: String, default: 'PÉRIODE' },
    compact: Boolean,
})
</script>

<template>
    <div class="entete-officiel">
        <div class="fm-entete">
            <span class="fm-logo"><img v-if="header.ministry?.logo_url" :src="header.ministry.logo_url" alt="" /></span>
            <div>
                <div class="fm-ministere">{{ header.ministry?.name || 'NOM DU MINISTÈRE' }}</div>
                <div class="fm-coord">{{ [header.ministry?.headquarters_address && 'Adresse : ' + header.ministry.headquarters_address, header.ministry?.email && 'Email : ' + header.ministry.email].filter(Boolean).join('     ') }}</div>
                <div v-if="header.ministry?.phone" class="fm-coord">Tél : {{ header.ministry.phone }}</div>
            </div>
            <span class="fm-logo"><img v-if="header.ministry?.logo_url" :src="header.ministry.logo_url" alt="" /></span>
        </div>
        <template v-if="!compact">
            <h1 class="fm-titre">{{ titre }}</h1>
            <div class="fm-infos">
                <div>RÉGION : <b>{{ header.church?.region }}</b><span v-if="header.church?.district"> · DISTRICT : <b>{{ header.church.district }}</b></span></div>
                <div>DÉPARTEMENT : <b>{{ header.church?.department }}</b></div>
                <div>ÉGLISE LOCALE : <b>{{ header.church?.name }}</b></div>
                <div>VILLE : <b>{{ header.church?.city }}</b></div>
                <div>PASTEUR LOCAL : <b>{{ header.church?.pastor }}</b></div>
                <div v-if="periode" class="fm-periode">{{ libellePeriode }} : <b style="text-transform: capitalize">{{ periode }}</b></div>
            </div>
        </template>
    </div>
</template>
