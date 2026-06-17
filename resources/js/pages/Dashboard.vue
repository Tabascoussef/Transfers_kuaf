<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TransferWorkspace from '@/components/transfers/TransferWorkspace.vue';
import { dashboard } from '@/routes';
import type { Team } from '@/types';

defineOptions({
    layout: (props: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
            },
        ],
    }),
});

</script>

<template>
    <Head title="Dashboard" />
    <div class="p-4 md:p-6">
        <TransferWorkspace />
    </div>
</template>
