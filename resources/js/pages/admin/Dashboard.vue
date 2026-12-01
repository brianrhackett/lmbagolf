
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowRight } from 'lucide-vue-next';
interface Season {
    id: number;
    year: number;
    course_name: string | null;
}

interface Match {
    id: number;
    status: string;
    team_1_number: number;
    team_2_number: number;
}

defineProps<{
    season: Season;
    completedWeeks: number;
    totalWeeks: number;
    nextWeek: number | null;
    nextMatches: Match[];
}>();
</script>

<template>

    <Head title="Admin Dashboard" />

    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-[#F3B321]">
                    League Administration
                </p>

                <h1 class="font-serif text-4xl">
                    Admin Dashboard
                </h1>

                <p class="mt-3 text-white/60">
                    {{ season.year }} Season · {{ season.course_name }}
                </p>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-12">
            <div class="mb-10 grid gap-5 md:grid-cols-3">
                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Active Season
                    </p>
                    <p class="mt-3 font-serif text-3xl text-[#0B1723]">
                        {{ season.year }}
                    </p>
                    <p class="mt-2 text-sm text-gray-500">
                        {{ season.course_name }}
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Season Progress
                    </p>
                    <p class="mt-3 font-mono text-3xl font-semibold text-[#0B1723]">
                        {{ completedWeeks }} / {{ totalWeeks }}
                    </p>
                    <p class="mt-2 text-sm text-gray-500">
                        Weeks completed
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Next Scheduled Week
                    </p>
                    <p class="mt-3 font-serif text-3xl text-[#0B1723]">
                        {{ nextWeek !== null ? `Week ${nextWeek}` : '—' }}
                    </p>
                    <p class="mt-2 text-sm text-gray-500">
                        {{ nextWeek !== null ? 'Awaiting scores' : 'Season schedule complete' }}
                    </p>
                </div>
            </div>

            <div class="grid gap-8 lg:grid-cols-3">
                <section class="lg:col-span-2">
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="font-serif text-2xl text-[#0B1723]">
                            Upcoming Score Entry
                        </h2>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                        <div
                            v-for="match in nextMatches"
                            :key="match.id"
                            class="flex items-center justify-between border-b border-gray-100 px-6 py-5 last:border-0"
                        >
                            <span class="font-semibold text-[#0B1723]">
                                Team {{ match.team_1_number }}
                            </span>

                            <span class="text-xs font-semibold uppercase text-gray-400">
                                VS
                            </span>

                            <span class="font-semibold text-[#0B1723]">
                                Team {{ match.team_2_number }}
                            </span>
                        </div>

                        <p
                            v-if="nextMatches.length === 0"
                            class="px-6 py-10 text-center text-sm text-gray-500"
                        >
                            No scheduled matches remaining.
                        </p>
                    </div>

                    <Link
                        v-if="nextWeek !== null"
                        :href="`/admin/scores?week=${nextWeek}`"
                        class="mt-5 inline-block rounded-md bg-[#F3B321] px-6 py-3 text-sm font-semibold text-[#0B1723] transition hover:bg-[#e2a51d]"
                    >
                        Enter Week {{ nextWeek }} Scores
                    </Link>
                </section>

                <section>
                    <h2 class="mb-5 font-serif text-2xl text-[#0B1723]">
                        League Management
                    </h2>

                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                        <div
                            v-for="item in [
                                { label: 'Manage Players', href: '/admin/players' },
                                { label: 'Manage Teams', href: '/admin/teams' },
                                { label: 'Manage Schedule', href: '/admin/schedule' },
                                { label: 'Manage Seasons', href: '/admin/seasons' },
                            ]"
                            :key="item.href"
                            class="border-b border-gray-100 last:border-0"
                        >
                            <Link
                                :href="item.href"
                                class="flex items-center justify-between px-6 py-4 text-sm font-semibold text-[#0B1723] transition hover:bg-gray-50"
                            >
                                {{ item.label }}
                                <span class="text-gray-400">
                                    <ArrowRight :size="12"/>
                                </span>
                            </Link>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </PublicLayout>
</template>
