
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface TeamStanding {
    id: number;
    number: number;
    points: number | string;
}

interface Season {
    id: number;
    year: number;
    course_name: string | null;
}

defineProps<{
    season: Season;
    standings: TeamStanding[];
    half: 'first' | 'second' | 'overall';
}>();

const tabs = [
    { label: 'First Half', value: 'first' },
    { label: 'Second Half', value: 'second' },
    { label: 'Overall', value: 'overall' },
];
</script>

<template>
    <Head title="Standings" />
    <PublicLayout>
        <div class="bg-[#0B1723] py-16 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    {{ season.year }} Season
                </p>

                <h1 class="font-serif text-4xl md:text-5xl">
                    League Standings
                </h1>

                <p class="mt-4 text-white/60">
                    Lombardia Mutual Benefit Association Golf League
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-8 flex flex-wrap gap-2 border-b border-gray-200">
                <Link
                    v-for="tab in tabs"
                    :key="tab.value"
                    :href="`/standings?half=${tab.value}`"
                    class="-mb-px border-b-2 px-5 py-3 text-sm font-semibold transition-colors"
                    :class="
                        half === tab.value
                            ? 'border-[#F3B321] text-[#0B1723]'
                            : 'border-transparent text-gray-500 hover:text-[#0B1723]'
                    "
                >
                    {{ tab.label }}
                </Link>
            </div>

            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                <table class="w-full text-left">
                    <thead class="bg-[#0B1723] text-white">
                        <tr class="text-xs uppercase tracking-wider">
                            <th class="px-6 py-4">Rank</th>
                            <th class="px-6 py-4">Team</th>
                            <th class="px-6 py-4 text-right">Points</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="(team, index) in standings"
                            :key="team.id"
                            class="border-b border-gray-100 last:border-0"
                        >
                            <td class="px-6 py-5 font-mono text-gray-500">
                                {{ index + 1 }}
                            </td>

                            <td class="px-6 py-5 font-semibold text-[#0B1723]">
                                Team {{ team.number }}
                            </td>

                            <td class="px-6 py-5 text-right font-mono text-lg font-semibold text-[#0B1723]">
                                {{ Number(team.points) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mt-5 text-sm text-gray-500">
                Standings are determined by total points earned during
                the selected portion of the season.
            </p>
        </main>
    </PublicLayout>
</template>
