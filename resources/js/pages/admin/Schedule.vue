<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';

interface MatchGroup {
    id: number;
    tee_order: number;
    positions: string;
    match_id: number;
    status: string;
    scheduled_at: string | null;
    team_1: number;
    team_2: number;
}

interface Team {
    id: number;
    number: number;
}

interface Matchup {
    id: number;
    team_1_id: number;
    team_2_id: number;
    status: string;
}

const props = defineProps<{
    season: {
        id: number;
        year: number;
    };
    weeks: number[];
    selectedWeek: number;
    groups: MatchGroup[];
    teams: Team[];
    matches: Matchup[];
}>();

const orderedGroups = ref<MatchGroup[]>([...props.groups]);

watch(
    () => props.groups,
    (groups) => {
        orderedGroups.value = [...groups];
        form.group_ids = groups.map((group) => group.id);
    }
);

const form = useForm({
    week: props.selectedWeek,
    group_ids: orderedGroups.value.map((group) => group.id),
});

const moveGroup = (index: number, direction: -1 | 1) => {
    const target = index + direction;

    if (target < 0 || target >= orderedGroups.value.length) {
        return;
    }

    const groups = [...orderedGroups.value];

    [groups[index], groups[target]] = [groups[target], groups[index]];

    orderedGroups.value = groups;
    form.group_ids = groups.map((group) => group.id);
};

const changeWeek = (event: Event) => {
    const target = event.target as HTMLSelectElement;

    router.get('/admin/schedule', {
        week: target.value,
    });
};

const saveOrder = () => {
    form.put('/admin/schedule/order', {
        preserveScroll: true,
    });
};

const matchupForm = useForm({
    week: props.selectedWeek,
    matchups: props.matches.map((match) => ({
        id: match.id,
        team_1_id: match.team_1_id,
        team_2_id: match.team_2_id,
    })),
});

const matchupsLocked = computed(() =>
    props.matches.some((match) => match.status === 'completed')
);

const saveMatchups = () => {
    matchupForm.put('/admin/schedule/matchups', {
        preserveScroll: true,
    });
};
</script>

<template>
    
    <Head title="Manage Schedule" />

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
                    Manage Schedule
                </h1>

                <p class="mt-3 text-white/60">
                    {{ season.year }} Season
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-5xl px-6 py-12">
            <div class="mb-8 flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-2xl text-[#0B1723]">
                        Week {{ selectedWeek }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Arrange foursomes in tee-off order.
                    </p>
                </div>

                <select
                    :value="selectedWeek"
                    class="rounded-md border border-gray-300 bg-white px-4 py-2"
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


            <section class="mb-10 rounded-lg border border-gray-200 bg-white p-6">
                <div class="mb-6">
                    <h3 class="font-serif text-2xl text-[#0B1723]">
                        Weekly Matchups
                    </h3>

                    <p class="mt-2 text-sm text-gray-500">
                        Assign each team to one matchup for Week {{ selectedWeek }}.
                    </p>
                </div>

                <div
                    v-if="matchupsLocked"
                    class="mb-6 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800"
                >
                    This week has completed matches. Matchups cannot be changed.
                </div>

                <div class="space-y-4">
                    <div
                        v-for="(matchup, index) in matchupForm.matchups"
                        :key="matchup.id"
                        class="grid items-center gap-4 rounded-md bg-[#F5F2EA] p-4 md:grid-cols-[100px_1fr_auto_1fr]"
                    >
                        <span class="text-sm font-semibold text-[#0B1723]">
                            Match {{ index + 1 }}
                        </span>

                        <select
                            v-model.number="matchup.team_1_id"
                            :disabled="matchupsLocked"
                            class="w-full rounded-md border border-gray-300 bg-white px-4 py-2 disabled:opacity-50"
                        >
                            <option
                                v-for="team in teams"
                                :key="team.id"
                                :value="team.id"
                            >
                                Team {{ team.number }}
                            </option>
                        </select>

                        <span class="text-center text-sm font-semibold text-gray-400">
                            vs
                        </span>

                        <select
                            v-model.number="matchup.team_2_id"
                            :disabled="matchupsLocked"
                            class="w-full rounded-md border border-gray-300 bg-white px-4 py-2 disabled:opacity-50"
                        >
                            <option
                                v-for="team in teams"
                                :key="team.id"
                                :value="team.id"
                            >
                                Team {{ team.number }}
                            </option>
                        </select>
                    </div>
                </div>

                <p
                    v-if="matchupForm.errors.matchups"
                    class="mt-4 text-sm text-red-600"
                >
                    {{ matchupForm.errors.matchups }}
                </p>

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        :disabled="matchupsLocked || matchupForm.processing"
                        class="rounded-md bg-[#F3B321] px-6 py-3 text-sm font-semibold text-[#0B1723] disabled:opacity-50"
                        @click="saveMatchups"
                    >
                        {{ matchupForm.processing ? 'Saving...' : 'Save Matchups' }}
                    </button>
                </div>
            </section>


            <div class="space-y-3">
                <div
                    v-for="(group, index) in orderedGroups"
                    :key="group.id"
                    class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 bg-white px-5 py-4"
                >
                    <div class="flex items-center gap-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-[#0B1723] font-mono text-lg font-semibold text-[#F3B321]">
                            {{ index + 1 }}
                        </div>

                        <div>
                            <p class="font-semibold text-[#0B1723]">
                                Team {{ group.team_1 }}
                                vs Team {{ group.team_2 }}
                            </p>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ group.positions.split('').join('–') }}
                                Foursome
                            </p>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            :disabled="index === 0"
                            class="rounded-md border border-gray-300 px-3 py-2 text-sm disabled:opacity-30"
                            aria-label="Move up"
                            @click="moveGroup(index, -1)"
                        >
                            ↑
                        </button>

                        <button
                            type="button"
                            :disabled="index === orderedGroups.length - 1"
                            class="rounded-md border border-gray-300 px-3 py-2 text-sm disabled:opacity-30"
                            aria-label="Move down"
                            @click="moveGroup(index, 1)"
                        >
                            ↓
                        </button>
                    </div>
                </div>
            </div>

            <p
                v-if="form.errors.group_ids"
                class="mt-4 text-sm text-red-600"
            >
                {{ form.errors.group_ids }}
            </p>

            <div class="mt-8 flex justify-end">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="rounded-md bg-[#F3B321] px-8 py-3 text-sm font-semibold text-[#0B1723] hover:bg-[#e2a51d] disabled:opacity-50"
                    @click="saveOrder"
                >
                    {{ form.processing ? 'Saving...' : 'Save Tee Order' }}
                </button>
            </div>
        </main>
    </PublicLayout>
</template>
