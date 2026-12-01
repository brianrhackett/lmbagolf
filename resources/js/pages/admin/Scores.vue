<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

import { ArrowLeft } from 'lucide-vue-next';

interface Player {
    player_id: number;
    name: string;
    team_number: number;
    position: string;
    score: number | null;
    total_points: number | null;
    absent: boolean;
    ball_earned: boolean;
}

interface Foursome {
    id: number;
    match_id: number;
    tee_order: number;
    positions: string;
    players: Player[];
}

const props = defineProps<{
    season: {
        id: number;
        year: number;
    };
    weeks: number[];
    selectedWeek: number;
    foursomes: Foursome[];
}>();

const form = useForm({
    week: props.selectedWeek,
    players: props.foursomes.flatMap((group) =>
        group.players.map((player) => ({
            match_id: group.match_id,
            player_id: player.player_id,
            position: player.position,
            score: player.score,
            total_points: player.total_points,
            absent: player.absent,
            ball_earned: player.ball_earned,
        }))
    ),
});

const getEntry = (matchId: number, playerId: number) => {
    return form.players.find(
        (entry) =>
            entry.match_id === matchId &&
            entry.player_id === playerId
    )!;
};

const completedEntries = computed(() =>
    form.players.filter(
        (entry) =>
            (entry.absent || entry.score !== null) &&
            entry.total_points !== null
    ).length
);

const save = () => {
    form.post('/admin/scores', {
        preserveScroll: true,
    });
};

const changeWeek = (event: Event) => {
    const target = event.target as HTMLSelectElement;

    router.get('/admin/scores', {
        week: target.value,
    });
};
</script>

<template>
    <Head title="Enter Scores" />
    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/admin"
                    class="mb-6 flex gap-2 items-center inline-block text-sm text-white/60 hover:text-[#F3B321]"
                >
                    <ArrowLeft :size="15" /> Admin Dashboard
                </Link>

                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    League Administration
                </p>

                <h1 class="font-serif text-4xl">
                    Weekly Score Entry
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
                        Week {{ selectedWeek }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ completedEntries }} of {{ form.players.length }}
                        results entered
                    </p>
                </div>

                <select
                    :value="selectedWeek"
                    class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm"
                    @change="changeWeek"
                >
                    <option
                        v-for="week in weeks"
                        :key="week"
                        :value="week"
                    >
                        Week {{ week }}
                    </option>
                </select>
            </div>

            <form @submit.prevent="save">
                <div class="space-y-6">
                    <section
                        v-for="group in foursomes"
                        :key="group.id"
                        class="overflow-hidden rounded-lg border border-gray-200 bg-white"
                    >
                        <div class="flex items-center justify-between bg-[#0B1723] px-6 py-4 text-white">
                            <div>
                                <h3 class="font-semibold">
                                    {{ group.positions.split('').join('–') }} Foursome
                                </h3>

                                <p class="mt-1 text-xs text-white/50">
                                    Tee Order {{ group.tee_order }}
                                </p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[650px] text-left">
                                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                                    <tr>
                                        <th class="px-5 py-3">Golfer</th>
                                        <th class="px-5 py-3">Team</th>
                                        <th class="px-5 py-3 text-center">Score</th>
                                        <th class="px-5 py-3 text-center">Points</th>
                                        <th class="px-5 py-3 text-center">Absent</th>
                                        <th class="px-5 py-3 text-center">Ball</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr
                                        v-for="player in group.players"
                                        :key="player.player_id"
                                        class="border-t border-gray-100"
                                    >
                                        <td class="px-5 py-4 font-semibold text-[#0B1723]">
                                            {{ player.name }}
                                            <span class="ml-1 text-xs text-gray-400">
                                                ({{ player.position }})
                                            </span>
                                        </td>

                                        <td class="px-5 py-4 text-sm text-gray-600">
                                            Team {{ player.team_number }}
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <input
                                                v-model.number="getEntry(group.match_id, player.player_id).score"
                                                type="number"
                                                min="1"
                                                max="99"
                                                :disabled="getEntry(group.match_id, player.player_id).absent"
                                                class="w-20 rounded-md border border-gray-300 px-3 py-2 text-center font-mono text-sm disabled:bg-gray-100"
                                            />
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <input
                                                v-model.number="getEntry(group.match_id, player.player_id).total_points"
                                                type="number"
                                                min="0"
                                                max="4"
                                                class="w-20 rounded-md border border-gray-300 px-3 py-2 text-center font-mono text-sm"
                                            />
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <input
                                                v-model="getEntry(group.match_id, player.player_id).absent"
                                                type="checkbox"
                                                class="rounded border-gray-300 text-[#F3B321] focus:ring-[#F3B321]"
                                            />
                                        </td>

                                        <td class="px-5 py-4 text-center">
                                            <input
                                                v-model="getEntry(group.match_id, player.player_id).ball_earned"
                                                type="checkbox"
                                                class="rounded border-gray-300 text-[#F3B321] focus:ring-[#F3B321]"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="mt-8 flex items-center justify-between">
                    <p
                        v-if="form.hasErrors"
                        class="text-sm text-red-600"
                    >
                        Please check the entered scores and points.
                    </p>

                    <div v-else></div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-[#F3B321] px-8 py-3 text-sm font-semibold text-[#0B1723] transition hover:bg-[#e2a51d] disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Scores' }}
                    </button>
                </div>
            </form>
        </main>
    </PublicLayout>
</template>
