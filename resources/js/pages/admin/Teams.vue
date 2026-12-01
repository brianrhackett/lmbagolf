<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface Player {
    id: number;
    name: string;
    position: string;
    previous_average: number | string | null;
}

interface Team {
    id: number;
    number: number;
    players: Player[];
}

defineProps<{
    season: {
        id: number;
        year: number;
    };
    teams: Team[];
}>();

const formatAverage = (value: number | string | null) => {
    return value === null ? '—' : Number(value).toFixed(2);
};
</script>

<template>
    
    <Head title="Manage Teams" />


    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/admin"
                    class="mb-6 inline-block text-sm text-white/60 hover:text-[#F3B321]"
                >
                    &larr; Admin Dashboard
                </Link>

                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    League Administration
                </p>

                <h1 class="font-serif text-4xl">
                    Manage Teams
                </h1>

                <p class="mt-3 text-white/60">
                    {{ season.year }} Season
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-2xl text-[#0B1723]">
                        Team Rosters
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ teams.length }} teams
                    </p>
                </div>

                <Link
                    href="/admin/players"
                    class="rounded-md bg-[#F3B321] px-5 py-3 text-sm font-semibold text-[#0B1723] hover:bg-[#e2a51d]"
                >
                    Manage Players
                </Link>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <section
                    v-for="team in teams"
                    :key="team.id"
                    class="overflow-hidden rounded-lg border border-gray-200 bg-white"
                >
                    <div class="flex items-center justify-between bg-[#0B1723] px-6 py-4 text-white">
                        <h3 class="font-serif text-xl">
                            Team {{ team.number }}
                        </h3>

                        <span class="text-xs text-white/50">
                            {{ team.players.length }} / 4 Players
                        </span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <div
                            v-for="player in team.players"
                            :key="player.id"
                            class="flex items-center justify-between gap-4 px-6 py-4"
                        >
                            <div class="flex items-center gap-4">
                                <span class="flex h-9 w-9 items-center justify-center rounded-md bg-[#F5F2EA] font-mono font-semibold text-[#0B1723]">
                                    {{ player.position }}
                                </span>

                                <span class="font-semibold text-[#0B1723]">
                                    {{ player.name }}
                                </span>
                            </div>

                            <div class="text-right">
                                <p class="font-mono text-sm font-semibold text-[#0B1723]">
                                    {{ formatAverage(player.previous_average) }}
                                </p>
                                <p class="text-xs text-gray-400">
                                    Previous Avg.
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="team.players.length === 0"
                            class="px-6 py-8 text-center text-sm text-gray-500"
                        >
                            No players assigned.
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </PublicLayout>
</template>