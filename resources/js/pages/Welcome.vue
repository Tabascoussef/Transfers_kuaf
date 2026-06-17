<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import TransferWorkspace from '@/components/transfers/TransferWorkspace.vue';
import { dashboard } from '@/routes';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);

const page = usePage();
const dashboardUrl = computed(() =>
    page.props.currentTeam ? dashboard(page.props.currentTeam.slug).url : '/',
);
</script>

<template>
    <Head title="Fanlarni Solishtirish" />

    <div class="min-h-screen bg-slate-50 text-slate-950">
        <div class="mx-auto w-full max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <header class="mx-auto mb-5 flex max-w-6xl items-center justify-end">
                <nav class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:justify-end sm:gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboardUrl"
                        class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        Boshqaruv
                    </Link>
                </nav>
            </header>

            <main class="pb-8">
                <div class="mx-auto max-w-6xl">
                    <TransferWorkspace />
                </div>
            </main>
        </div>
    </div>
</template>
