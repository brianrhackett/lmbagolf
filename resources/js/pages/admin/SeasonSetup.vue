<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    generateSnakeDraft,
    type DraftTeam,
} from '@/lib/snakeDraft';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';

interface Player {
    id: number;
    first_name: string;
    last_name: string;
    average: number | null;
}

interface Season {
    id: number;
    year: number;
    course_name: string;
}

const props = defineProps<{
    season: Season;
    previousSeason: Season | null;
    players: Player[];
}>();

interface SelectedPlayer {
    id: number | null;
    first_name: string;
    last_name: string;
    average: number | null;
    is_new: boolean;
}

const selectedPlayers = ref<SelectedPlayer[]>([]);

const selectedIds = computed(() =>
    selectedPlayers.value
        .filter((player) => !player.is_new)
        .map((player) => player.id)
);

const availablePlayers = computed(() =>
    props.players.filter(
        (player) => !selectedIds.value.includes(player.id)
    )
);

const selectedCount = computed(() => selectedPlayers.value.length);

const canGenerate = computed(() =>
    selectedCount.value === 24 &&
    selectedPlayers.value.every(
        (player) =>
            player.average !== null &&
            Number.isFinite(Number(player.average)) &&
            Number(player.average) > 0 &&
            player.first_name.trim() !== '' &&
            player.last_name.trim() !== ''
    )
);

const addReturningPlayer = (id: number) => {
    const player = props.players.find((player) => player.id === id);

    if (!player || selectedCount.value >= 24) {
        return;
    }

    selectedPlayers.value.push({
        ...player,
        is_new: false,
    });
};

const addNewPlayer = () => {
    if (selectedCount.value >= 24) {
        return;
    }

    selectedPlayers.value.push({
        id: null,
        first_name: '',
        last_name: '',
        average: null,
        is_new: true,
    });
};

const removePlayer = (index: number) => {
    selectedPlayers.value.splice(index, 1);
};

const playerToAdd = ref<number | ''>('');

const addSelectedPlayer = () => {
    if (playerToAdd.value === '') {
        return;
    }

    addReturningPlayer(Number(playerToAdd.value));
    playerToAdd.value = '';
};

const draftTeams = ref<DraftTeam[]>([]);
const showingPreview = ref(false);

const generateTeams = () => {
    if (!canGenerate.value) {
        return;
    }

    draftTeams.value = generateSnakeDraft(
        selectedPlayers.value.map((player) => ({
            ...player,
            average: Number(player.average),
        }))
    );

    showingPreview.value = true;
};

const swapSelection = ref<{
    teamNumber: number;
    position: string;
} | null>(null);

const selectForSwap = (teamNumber: number, position: string) => {
    if (!swapSelection.value) {
        swapSelection.value = { teamNumber, position };
        return;
    }

    const first = swapSelection.value;

    if (
        first.teamNumber === teamNumber &&
        first.position === position
    ) {
        swapSelection.value = null;
        return;
    }

    const firstTeam = draftTeams.value.find(
        (team) => team.number === first.teamNumber
    );

    const secondTeam = draftTeams.value.find(
        (team) => team.number === teamNumber
    );

    if (!firstTeam || !secondTeam) {
        return;
    }

    const firstIndex = firstTeam.players.findIndex(
        (player) => player.position === first.position
    );

    const secondIndex = secondTeam.players.findIndex(
        (player) => player.position === position
    );

    if (firstIndex === -1 || secondIndex === -1) {
        return;
    }

    const firstPlayer = firstTeam.players[firstIndex];
    const secondPlayer = secondTeam.players[secondIndex];

    // Preserve each destination slot's position.
    firstTeam.players[firstIndex] = {
        ...secondPlayer,
        position: first.position as 'A' | 'B' | 'C' | 'D',
    };

    secondTeam.players[secondIndex] = {
        ...firstPlayer,
        position: position as 'A' | 'B' | 'C' | 'D',
    };

    swapSelection.value = null;
};

const savingTeams = ref(false);

const saveTeams = () => {
    if (!showingPreview.value || savingTeams.value) {
        return;
    }

    router.post(
        `/admin/seasons/${props.season.id}/teams`,
        {
            teams: draftTeams.value.map((team) => ({
                number: team.number,
                players: team.players.map((player) => ({
                    id: player.id,
                    first_name: player.first_name,
                    last_name: player.last_name,
                    average: player.average,
                    position: player.position,
                    is_new: player.is_new,
                })),
            })),
        },
        {
            preserveScroll: true,
            onStart: () => {
                savingTeams.value = true;
            },
            onFinish: () => {
                savingTeams.value = false;
            },
            onError: (errors) => {
                console.error('Unable to save teams:', errors);
            },
        }
    );
};
</script>

<template>
    
    <Head title="Setup Season" />

    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/admin/seasons"
                    class="mb-6 flex items-center gap-2 inline-block text-sm text-white/60 hover:text-gold"
                >
                    <ArrowLeft :size=15 /> Seasons
                </Link>

                <h1 class="mb-2 font-serif text-4xl">
                    {{ season.year }} Season Setup
                </h1>

                <p class="mb-10">
                    Select 24 golfers and confirm their previous-season averages.
                </p>
            </div>
        </div>
        <div class="mx-auto max-w-5xl px-6 py-12">

            <div class="mt-8 rounded-lg bg-[#0B1723] p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-white/60">
                            Golfers Selected
                        </p>

                        <p class="mt-1 font-mono text-3xl font-semibold">
                            {{ selectedCount }} / 24
                        </p>
                    </div>

                    <div class="text-right text-sm text-white/60">
                        <p v-if="previousSeason">
                            Averages from {{ previousSeason.year }}
                        </p>

                        <p v-else>
                            No previous season available
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-end gap-4">
                <div class="min-w-64 flex-1">
                    <label class="mb-2 block text-sm font-medium">
                        Returning Golfer
                    </label>

                    <select
                        v-model="playerToAdd"
                        :disabled="selectedCount >= 24"
                        class="w-full rounded-md border border-gray-300 bg-white px-4 py-3"
                    >
                        <option value="">
                            Select a golfer...
                        </option>

                        <option
                            v-for="player in availablePlayers"
                            :key="player.id"
                            :value="player.id"
                        >
                            {{ player.first_name }} {{ player.last_name }}
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    :disabled="playerToAdd === '' || selectedCount >= 24"
                    class="rounded-md bg-[#0B1723] px-5 py-3 font-semibold text-white disabled:opacity-40"
                    @click="addSelectedPlayer"
                >
                    Add Golfer
                </button>

                <button
                    type="button"
                    :disabled="selectedCount >= 24"
                    class="rounded-md border border-[#0B1723] px-5 py-3 font-semibold text-[#0B1723] disabled:opacity-40"
                    @click="addNewPlayer"
                >
                    + New Golfer
                </button>
            </div>

            <div class="mt-8 overflow-hidden rounded-lg border border-gray-200 bg-white">
                <div
                    v-if="selectedPlayers.length === 0"
                    class="p-10 text-center text-gray-500"
                >
                    No golfers selected yet.
                </div>

                <div
                    v-for="(player, index) in selectedPlayers"
                    :key="player.is_new ? `new-${index}` : player.id!"
                    class="grid gap-4 border-b border-gray-100 p-4 last:border-b-0 md:grid-cols-[40px_1fr_1fr_120px_auto]"
                >
                    <div class="flex items-center font-mono text-sm text-gray-400">
                        {{ index + 1 }}
                    </div>

                    <input
                        v-model="player.first_name"
                        :readonly="!player.is_new"
                        placeholder="First Name"
                        class="rounded-md border border-gray-300 px-3 py-2 read-only:bg-gray-50"
                    />

                    <input
                        v-model="player.last_name"
                        :readonly="!player.is_new"
                        placeholder="Last Name"
                        class="rounded-md border border-gray-300 px-3 py-2 read-only:bg-gray-50"
                    />

                    <input
                        v-model.number="player.average"
                        type="number"
                        step="0.01"
                        min="0.01"
                        placeholder="Average"
                        class="rounded-md border border-gray-300 px-3 py-2 font-mono"
                    />

                    <button
                        type="button"
                        class="text-sm font-medium text-red-600 hover:text-red-800"
                        @click="removePlayer(index)"
                    >
                        Remove
                    </button>
                </div>
            </div>

            <div class="mt-8 flex justify-end">
                <button
                    type="button"
                    :disabled="!canGenerate"
                    class="rounded-md bg-[#F3B321] px-8 py-3 font-semibold text-[#0B1723] disabled:opacity-40"
                    @click="generateTeams"
                >
                    Generate Teams
                </button>
            </div>

            <section
                v-if="showingPreview"
                class="mt-12"
            >
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="font-serif text-3xl text-[#0B1723]">
                            Draft Preview
                        </h2>

                        <p class="mt-2 text-sm text-gray-500">
                            Golfers ranked by average and assigned using the snake draft.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="text-sm font-semibold text-gray-500 hover:text-[#0B1723]"
                        @click="showingPreview = false"
                    >
                        Back to Selection
                    </button>
                </div>

                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <p class="mb-5 text-sm text-gray-500">
                        Click a golfer, then click another golfer to swap their team assignments.
                    </p>
                    <div
                        v-for="team in draftTeams"
                        :key="team.number"
                        class="overflow-hidden rounded-lg border border-gray-200 bg-white"
                    >
                        <div class="bg-[#0B1723] px-5 py-4 text-white">
                            <h3 class="font-serif text-xl">
                                Team {{ team.number }}
                            </h3>
                        </div>

                        <div class="divide-y divide-gray-100">
                            <button
                                v-for="player in team.players"
                                :key="player.position"
                                type="button"
                                class="flex w-full items-center gap-4 px-5 py-4 text-left transition-colors hover:bg-[#F5F2EA]"
                                :class="{
                                    'bg-amber-100':
                                        swapSelection?.teamNumber === team.number &&
                                        swapSelection?.position === player.position,
                                }"
                                @click="selectForSwap(team.number, player.position)"
                            >
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-[#F5F2EA] font-semibold text-[#0B1723]">
                                    {{ player.position }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-[#0B1723]">
                                        {{ player.first_name }} {{ player.last_name }}
                                    </p>

                                    <p class="text-xs text-gray-400">
                                        Overall Rank #{{ player.rank }}
                                    </p>
                                </div>

                                <span class="font-mono text-sm font-semibold text-[#0B1723]">
                                    {{ player.average.toFixed(2) }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end">
                    <button
                        type="button"
                        :disabled="savingTeams"
                        class="rounded-md bg-[#F3B321] px-8 py-3 font-semibold text-[#0B1723] disabled:opacity-50"
                        @click="saveTeams"
                    >
                        {{ savingTeams ? 'Saving Teams...' : 'Confirm & Save Teams' }}
                    </button>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
