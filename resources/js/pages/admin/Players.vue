<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';
interface Player {
    assignment_id: number;
    id: number;
    first_name: string;
    last_name: string;
    team_id: number;
    team_number: number;
    position: string;
    previous_season_average: number | string | null;
    start_week: number;
    end_week: number | null;
}

interface Team {
    id: number;
    number: number;
}

interface AvailablePlayer {
    id: number;
    first_name: string;
    last_name: string;
}

const props = defineProps<{
    season: {
        id: number;
        year: number;
    };
    players: Player[];
    teams: Team[];
    availablePlayers: AvailablePlayer[];
}>();

const editingPlayer = ref<number | null>(null);
const showForm = ref(false);

const activePlayers = computed(() =>
    props.players.filter((player) => player.end_week === null)
);

const formerPlayers = computed(() =>
    props.players.filter((player) => player.end_week !== null)
);

const form = useForm({
    first_name: '',
    last_name: '',
    team_id: '' as number | '',
    position: 'A',
    previous_season_average: '' as string | number,
});

const resetForm = () => {
    editingPlayer.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = false;
};

const addPlayer = () => {
    resetForm();
    showForm.value = true;
};

const editPlayer = (player: Player) => {
    editingPlayer.value = player.id;

    form.first_name = player.first_name;
    form.last_name = player.last_name;
    form.team_id = player.team_id;
    form.position = player.position;
    form.previous_season_average =
        player.previous_season_average ?? '';

    form.clearErrors();
    showForm.value = true;

    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
};

const savePlayer = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    };

    if (editingPlayer.value !== null) {
        form.put(`/admin/players/${editingPlayer.value}`, options);
    } else {
        form.post('/admin/players', options);
    }
};


const replacingPlayer = ref<Player | null>(null);

const replacementForm = useForm({
    effective_week: 14,
    replacement_type: 'new' as 'new' | 'existing',
    existing_player_id: '' as number | '',
    first_name: '',
    last_name: '',
    previous_season_average: '' as string | number,
});

const openReplacement = (player: Player) => {
    replacingPlayer.value = player;

    replacementForm.reset();
    replacementForm.clearErrors();

    replacementForm.effective_week = Math.min(
        player.start_week + 1,
        20
    );
};

const cancelReplacement = () => {
    replacingPlayer.value = null;
    replacementForm.reset();
    replacementForm.clearErrors();
};

const submitReplacement = () => {
    if (!replacingPlayer.value) {
        return;
    }

    replacementForm.post(
        `/admin/players/assignments/${replacingPlayer.value.assignment_id}/replace`,
        {
            preserveScroll: true,
            onSuccess: cancelReplacement,
        }
    );
};

</script>

<template>
    
    <Head title="Manage Players" />


    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/admin"
                    class="mb-6 flex items-center gap-2 inline-block text-sm text-white/60 hover:text-[#F3B321]"
                >
                    <ArrowLeft :size=15 /> Admin Dashboard
                </Link>

                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    League Administration
                </p>

                <h1 class="font-serif text-4xl">
                    Manage Players
                </h1>

                <p class="mt-3 text-white/60">
                    {{ season.year }} Season
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="font-serif text-2xl text-[#0B1723]">
                        Season Roster
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ activePlayers.length }} golfers
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-md bg-[#F3B321] px-5 py-3 text-sm font-semibold text-[#0B1723] hover:bg-[#e2a51d]"
                    @click="addPlayer"
                >
                    Add Player
                </button>
            </div>

            <section
                v-if="showForm"
                class="mb-8 rounded-lg border border-gray-200 bg-white p-6"
            >
                <h3 class="mb-6 font-serif text-2xl text-[#0B1723]">
                    {{ editingPlayer === null ? 'Add Player' : 'Edit Player' }}
                </h3>

                <form
                    class="grid gap-5 md:grid-cols-2"
                    @submit.prevent="savePlayer"
                >
                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            First Name
                        </label>
                        <input
                            v-model="form.first_name"
                            type="text"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />
                        <p v-if="form.errors.first_name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.first_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Last Name
                        </label>
                        <input
                            v-model="form.last_name"
                            type="text"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />
                        <p v-if="form.errors.last_name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.last_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Team
                        </label>
                        <select
                            v-model="form.team_id"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        >
                            <option value="">Select Team</option>
                            <option
                                v-for="team in teams"
                                :key="team.id"
                                :value="team.id"
                            >
                                Team {{ team.number }}
                            </option>
                        </select>
                        <p v-if="form.errors.team_id" class="mt-1 text-sm text-red-600">
                            {{ form.errors.team_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Position
                        </label>
                        <select
                            v-model="form.position"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        >
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                        </select>
                        <p v-if="form.errors.position" class="mt-1 text-sm text-red-600">
                            {{ form.errors.position }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Previous Season Average
                        </label>
                        <input
                            v-model="form.previous_season_average"
                            type="number"
                            step="0.01"
                            min="0"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />
                        <p
                            v-if="form.errors.previous_season_average"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.previous_season_average }}
                        </p>
                    </div>

                    <div class="flex items-end justify-end gap-3">
                        <button
                            type="button"
                            class="rounded-md border border-gray-300 px-5 py-2 text-sm font-semibold"
                            @click="resetForm"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#F3B321] px-6 py-2 text-sm font-semibold text-[#0B1723] disabled:opacity-50"
                        >
                            {{ form.processing ? 'Saving...' : 'Save Player' }}
                        </button>
                    </div>
                </form>
            </section>


            <section
                v-if="replacingPlayer"
                class="mb-8 rounded-lg border border-gray-200 bg-white p-6"
            >
                <h3 class="font-serif text-2xl text-[#0B1723]">
                    Replace {{ replacingPlayer.first_name }}
                    {{ replacingPlayer.last_name }}
                </h3>

                <p class="mt-2 text-sm text-gray-500">
                    Team {{ replacingPlayer.team_number }} —
                    Position {{ replacingPlayer.position }}
                </p>

                <form
                    class="mt-6 grid gap-5 md:grid-cols-2"
                    @submit.prevent="submitReplacement"
                >
                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Replacement Starts Week
                        </label>

                        <input
                            v-model.number="replacementForm.effective_week"
                            type="number"
                            :min="replacingPlayer.start_week + 1"
                            max="20"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />

                        <p
                            v-if="replacementForm.errors.effective_week"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ replacementForm.errors.effective_week }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Replacement Type
                        </label>

                        <select
                            v-model="replacementForm.replacement_type"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        >
                            <option value="new">New Golfer</option>
                            <option value="existing">Existing Golfer</option>
                        </select>
                    </div>

                    <template v-if="replacementForm.replacement_type === 'new'">
                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                First Name
                            </label>

                            <input
                                v-model="replacementForm.first_name"
                                type="text"
                                class="w-full rounded-md border border-gray-300 px-4 py-2"
                            />
                            <p v-if="replacementForm.errors.first_name" class="mt-1 text-sm text-red-600">
                                {{ replacementForm.errors.first_name }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold">
                                Last Name
                            </label>

                            <input
                                v-model="replacementForm.last_name"
                                type="text"
                                class="w-full rounded-md border border-gray-300 px-4 py-2"
                            />
                            <p v-if="replacementForm.errors.last_name" class="mt-1 text-sm text-red-600">
                                {{ replacementForm.errors.last_name }}
                            </p>
                        </div>
                    </template>

                    <div v-else class="md:col-span-2">
                        <label class="mb-2 block text-sm font-semibold">
                            Select Existing Golfer
                        </label>

                        <select
                            v-model="replacementForm.existing_player_id"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        >
                            <option value="">Select a golfer</option>

                            <option
                                v-for="player in availablePlayers"
                                :key="player.id"
                                :value="player.id"
                            >
                                {{ player.last_name }}, {{ player.first_name }}
                            </option>
                        </select>

                        <p
                            v-if="replacementForm.errors.existing_player_id"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ replacementForm.errors.existing_player_id }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Replacement's Previous Average
                        </label>

                        <input
                            v-model="replacementForm.previous_season_average"
                            type="number"
                            step="0.01"
                            min="0"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />

                        <p
                            v-if="replacementForm.errors.previous_season_average"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ replacementForm.errors.previous_season_average }}
                        </p>
                    </div>

                    <div class="flex items-end justify-end gap-3">
                        <button
                            type="button"
                            class="rounded-md border border-gray-300 px-5 py-2 text-sm font-semibold"
                            @click="cancelReplacement"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="replacementForm.processing"
                            class="rounded-md bg-[#F3B321] px-6 py-2 text-sm font-semibold text-[#0B1723] disabled:opacity-50"
                        >
                            {{ replacementForm.processing ? 'Replacing...' : 'Replace Player' }}
                        </button>
                    </div>
                </form>
            </section>

            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="w-full min-w-[650px] text-left">
                    <thead class="bg-[#0B1723] text-xs uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-5 py-4">Player</th>
                            <th class="px-5 py-4">Team</th>
                            <th class="px-5 py-4">Position</th>
                            <th class="px-5 py-4 text-right">Previous Avg.</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="player in activePlayers"
                            :key="player.id"
                            class="border-b border-gray-100 last:border-0"
                        >
                            <td class="px-5 py-4 font-semibold text-[#0B1723]">
                                {{ player.first_name }} {{ player.last_name }}
                            </td>

                            <td class="px-5 py-4">
                                Team {{ player.team_number }}
                            </td>

                            <td class="px-5 py-4 font-mono">
                                {{ player.position }}
                            </td>

                            <td class="px-5 py-4 text-right font-mono">
                                {{
                                    player.previous_season_average === null
                                        ? '—'
                                        : Number(player.previous_season_average).toFixed(2)
                                }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <button
                                    type="button"
                                    class="text-sm font-semibold text-[#B8860B] hover:underline"
                                    @click="editPlayer(player)"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    class="ml-4 text-sm font-semibold text-[#B8860B] hover:underline"
                                    @click="openReplacement(player)"
                                >
                                    Replace
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <section v-if="formerPlayers.length" class="mt-12">
                <div class="mb-6">
                    <h2 class="font-serif text-2xl text-[#0B1723]">
                        Former Season Players
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Golfers who left or changed assignments during the season.
                    </p>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                    <table class="w-full min-w-[600px] text-left">
                        <thead class="bg-[#0B1723] text-xs uppercase tracking-wider text-white">
                            <tr>
                                <th class="px-5 py-4">Player</th>
                                <th class="px-5 py-4">Team</th>
                                <th class="px-5 py-4">Position</th>
                                <th class="px-5 py-4">Weeks Played</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="player in formerPlayers"
                                :key="player.assignment_id"
                                class="border-b border-gray-100 last:border-0"
                            >
                                <td class="px-5 py-4 font-semibold text-[#0B1723]">
                                    {{ player.first_name }} {{ player.last_name }}
                                </td>

                                <td class="px-5 py-4">
                                    Team {{ player.team_number }}
                                </td>

                                <td class="px-5 py-4 font-mono">
                                    {{ player.position }}
                                </td>

                                <td class="px-5 py-4 font-mono">
                                    {{ player.start_week }}–{{ player.end_week }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </PublicLayout>
</template>