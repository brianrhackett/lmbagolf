<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface Season {
    id: number;
    year: number;
}

interface Player {
    id: number;
    name: string;
    team_number: number;
    position: string;
    previous_average: number | string | null;
}

interface Stats {
    rounds_played: number;
    average: number | null;
    low_round: number | null;
    total_points: number;
    balls: number;
}

interface Round {
    week: number;
    score: number | null;
    handicap: number | null;
    absent: boolean;
    points: number | null;
    ball_earned: boolean;
    opponent_team: number;
}

defineProps<{
    season: Season;
    player: Player;
    stats: Stats;
    rounds: Round[];
}>();

const formatAverage = (value: number | string | null) => {
    return value === null ? '—' : Number(value).toFixed(2);
};
</script>

<template>
    <Head title="Player Edit" />

    <PublicLayout>
        <div class="bg-[#0B1723] py-16 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/players"
                    class="mb-8 inline-block text-sm text-white/60 transition hover:text-[#F3B321]"
                >
                    &larr; All Players
                </Link>

                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    {{ season.year }} Season
                </p>

                <h1 class="font-serif text-4xl md:text-5xl">
                    {{ player.name }}
                </h1>

                <p class="mt-4 text-white/60">
                    Team {{ player.team_number }}
                    <span class="mx-2 text-white/30">|</span>
                    Position {{ player.position }}
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-12 grid grid-cols-2 gap-4 md:grid-cols-5">
                <div
                    v-for="stat in [
                        { label: 'Average', value: formatAverage(stats.average) },
                        { label: 'Rounds', value: stats.rounds_played },
                        { label: 'Low Round', value: stats.low_round ?? '—' },
                        { label: 'Points', value: stats.total_points },
                        { label: 'Balls', value: stats.balls },
                    ]"
                    :key="stat.label"
                    class="rounded-lg border border-gray-200 bg-white p-5"
                >
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                        {{ stat.label }}
                    </p>

                    <p class="mt-3 font-mono text-3xl font-semibold text-[#0B1723]">
                        {{ stat.value }}
                    </p>
                </div>
            </div>

            <div class="mb-8">
                <h2 class="font-serif text-2xl text-[#0B1723]">
                    Scoring History
                </h2>

                <p class="mt-2 text-sm text-gray-500">
                    Previous Season Average:
                    <span class="font-semibold text-[#0B1723]">
                        {{ formatAverage(player.previous_average) }}
                    </span>
                </p>
            </div>

            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="w-full min-w-[650px] text-left">
                    <thead class="bg-[#0B1723] text-xs uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-5 py-4">Week</th>
                            <th class="px-5 py-4">Opponent</th>
                            <th class="px-5 py-4 text-right">Score</th>
                            <th class="px-5 py-4 text-right">Handicap</th>
                            <th class="px-5 py-4 text-right">Points</th>
                            <th class="px-5 py-4 text-center">Ball</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="round in rounds"
                            :key="round.week"
                            class="border-b border-gray-100 last:border-0 hover:bg-gray-50"
                        >
                            <td class="px-5 py-4 font-mono font-semibold text-[#0B1723]">
                                {{ round.week }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                Team {{ round.opponent_team }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                <span
                                    v-if="round.absent"
                                    class="font-semibold text-red-600"
                                >
                                    A
                                </span>
                                <span v-else>
                                    {{ round.score ?? '—' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                {{ round.handicap ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono font-semibold">
                                {{ round.points ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <span
                                    v-if="round.ball_earned"
                                    class="font-semibold text-[#B8860B]"
                                >
                                    ●
                                </span>
                                <span v-else class="text-gray-300">
                                    —
                                </span>
                            </td>
                        </tr>

                        <tr v-if="rounds.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-gray-500"
                            >
                                No completed rounds recorded yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mt-5 text-sm text-gray-500">
                Scoring averages exclude absences. Handicap values are shown
                only where recorded.
            </p>
        </main>
    </PublicLayout>
</template>
