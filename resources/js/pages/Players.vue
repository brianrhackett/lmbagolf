<script setup lang="ts">
import { computed, ref } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

interface Player {
    id: number;
    first_name: string;
    last_name: string;
    team_number: number;
    position: string;
    rounds_played: number | string;
    average: number | string | null;
    total_points: number | string;
    balls: number | string;
}

interface Season {
    id: number;
    year: number;
}

const props = defineProps<{
    season: Season;
    players: Player[];
}>();

const selectedTeam = ref('all');

const filteredPlayers = computed(() => {
    if (selectedTeam.value === 'all') {
        return props.players;
    }

    return props.players.filter(
        (player) => String(player.team_number) === selectedTeam.value
    );
});

const formatAverage = (average: Player['average']) => {
    return average === null ? '—' : Number(average).toFixed(2);
};
</script>

<template>
    <Head title="League Players" />
    <PublicLayout>
        <div class="bg-[#0B1723] py-16 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    {{ season.year }} Season
                </p>

                <h1 class="font-serif text-4xl md:text-5xl">
                    League Players
                </h1>

                <p class="mt-4 text-white/60">
                    Player statistics and season performance
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-2xl text-[#0B1723]">
                        Player Statistics
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ filteredPlayers.length }} golfers
                    </p>
                </div>

                <select
                    v-model="selectedTeam"
                    class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-[#0B1723] focus:border-[#F3B321] focus:ring-[#F3B321]"
                >
                    <option value="all">All Teams</option>
                    <option
                        v-for="number in 6"
                        :key="number"
                        :value="String(number)"
                    >
                        Team {{ number }}
                    </option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="w-full min-w-[760px] text-left">
                    <thead class="bg-[#0B1723] text-xs uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-5 py-4">Player</th>
                            <th class="px-5 py-4">Team</th>
                            <th class="px-5 py-4">Pos.</th>
                            <th class="px-5 py-4 text-right">Rounds</th>
                            <th class="px-5 py-4 text-right">Avg.</th>
                            <th class="px-5 py-4 text-right">Points</th>
                            <th class="px-5 py-4 text-right">Balls</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="player in filteredPlayers"
                            :key="player.id"
                            class="border-b border-gray-100 last:border-0 hover:bg-gray-50"
                        >
                            <td class="px-5 py-4 font-semibold text-[#0B1723]">
                                <Link
                                    :href="`/players/${player.id}`"
                                    class="transition-colors hover:text-[#B8860B]"
                                >
                                    {{ player.first_name }} {{ player.last_name }}
                                </Link>
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                Team {{ player.team_number }}
                            </td>

                            <td class="px-5 py-4 font-mono text-gray-600">
                                {{ player.position }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                {{ player.rounds_played }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                {{ formatAverage(player.average) }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono font-semibold">
                                {{ Number(player.total_points) }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                {{ player.balls }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mt-5 text-sm text-gray-500">
                Averages reflect recorded rounds played and exclude absences.
                Official league handicaps may use a different calculation.
            </p>
        </main>
    </PublicLayout>
</template>
