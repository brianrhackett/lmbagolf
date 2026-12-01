<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

interface Team {
    id: number;
    number: number;
    points: number | null;
}

interface MatchGroup {
    id: number;
    tee_order: number;
    positions: string;
}

interface LeagueMatch {
    id: number;
    team1: Team;
    team2: Team;
    status: string;
    groups: MatchGroup[];
}

interface Season {
    id: number;
    year: number;
    course_name: string | null;
}

defineProps<{
    season: Season;
    weeks: number[];
    selectedWeek: number;
    matches: LeagueMatch[];
}>();

const formatPositions = (positions: string) => {
    return positions.split('').join('–');
};
</script>

<template>
    <Head title="Schedule" />
    <PublicLayout>
        <div class="bg-[#0B1723] py-16 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    {{ season.year }} Season
                </p>

                <h1 class="font-serif text-4xl md:text-5xl">
                    League Schedule
                </h1>

                <p class="mt-4 text-white/60">
                    {{ season.course_name ?? 'LMBA Golf League' }}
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
                        {{ selectedWeek <= 10 ? 'First Half' : 'Second Half' }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="selectedWeek > weeks[0]"
                        :href="`/schedule?week=${selectedWeek - 1}`"
                        class="rounded-md border border-gray-300 px-3 py-2 text-sm text-[#0B1723] hover:bg-white"
                    >
                        Previous
                    </Link>

                    <select
                        :value="selectedWeek"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-[#0B1723]"
                        @change="
                            $inertia.visit(
                                `/schedule?week=${($event.target as HTMLSelectElement).value}`
                            )
                        "
                    >
                        <option
                            v-for="week in weeks"
                            :key="week"
                            :value="week"
                        >
                            Week {{ week }}
                        </option>
                    </select>

                    <Link
                        v-if="selectedWeek < weeks[weeks.length - 1]"
                        :href="`/schedule?week=${selectedWeek + 1}`"
                        class="rounded-md border border-gray-300 px-3 py-2 text-sm text-[#0B1723] hover:bg-white"
                    >
                        Next
                    </Link>
                </div>
            </div>

            <div class="space-y-6">
                <div
                    v-for="match in matches"
                    :key="match.id"
                    class="overflow-hidden rounded-lg border border-gray-200 bg-white"
                >
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-[#0B1723] px-6 py-5 text-white">
                        <div class="flex items-center gap-5">
                            <div>
                                <p class="text-xs text-white/50">TEAM</p>
                                <p class="text-xl font-semibold">
                                    {{ match.team1.number }}
                                </p>
                            </div>

                            <span class="text-sm text-white/40">VS</span>

                            <div>
                                <p class="text-xs text-white/50">TEAM</p>
                                <p class="text-xl font-semibold">
                                    {{ match.team2.number }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="match.status === 'completed'"
                            class="font-mono text-2xl font-semibold text-[#F3B321]"
                        >
                            {{ match.team1.points }} – {{ match.team2.points }}
                        </div>

                        <span
                            v-else
                            class="text-xs font-semibold uppercase tracking-wider text-white/50"
                        >
                            {{ match.status }}
                        </span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <div
                            v-for="group in match.groups"
                            :key="group.id"
                            class="flex items-center justify-between px-6 py-4"
                        >
                            <div>
                                <p class="text-sm font-semibold text-[#0B1723]">
                                    {{ formatPositions(group.positions) }} Foursome
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Team {{ match.team1.number }} &amp;
                                    Team {{ match.team2.number }}
                                </p>
                            </div>

                            <div class="text-right">
                                <p class="font-mono text-lg font-semibold text-[#0B1723]">
                                    {{ group.tee_order }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    Tee Order
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="matches.length === 0" class="py-12 text-center text-gray-500">
                No matches scheduled for this week.
            </p>
        </main>
    </PublicLayout>
</template>
