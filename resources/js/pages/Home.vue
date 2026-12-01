<script setup lang="ts">

interface Season {
    id: number;
    year: number;
    course_name: string | null;
}

interface HalfLeader {
    number: number;
    first_half_points: number | string;
    second_half_points: number | string;
}

interface LatestResult {
    id: number;
    status: string;
    team_1_number: number;
    team_2_number: number;
    team_1_points: number | string;
    team_2_points: number | string;
}

interface Standing {
    number: number;
    points: number | string;
}

interface UpcomingMatch {
    id: number;
    status: string;
    team_1_number: number;
    team_2_number: number;
}

defineProps<{
    season: Season;
    completedWeeks: number;
    totalWeeks: number;
    latestWeek: number | null;
    firstHalfLeader: HalfLeader | null;
    secondHalfLeader: HalfLeader | null;
    latestResults: LatestResult[];
    standings: Standing[];
    upcomingWeek: number | null;
    upcomingMatches: UpcomingMatch[];
    currentHalf: 'first' | 'second';
}>();


import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Flag, Trophy, Users } from 'lucide-vue-next';
import PublicLayout from '@/layouts/PublicLayout.vue';

</script>

<template>
    <Head title="Home" />

    <PublicLayout>
        <!-- Hero -->
        <section class="relative overflow-hidden bg-navy text-ivory">
            <div class="absolute inset-0 bg-gradient-to-br from-navy via-navy to-[#1c3448]"></div>

            <div class="relative mx-auto max-w-7xl px-6 py-16 md:py-20">
                <div class="mb-6 flex items-center gap-3">
                    <span class="h-px w-8 bg-gold"></span>
                    <span class="text-xs font-bold uppercase tracking-[0.25em] text-gold">
                        {{ season.year }} Golf Season
                    </span>
                </div>

                <h1 class="max-w-3xl font-serif text-5xl leading-tight font-semibold md:text-7xl">
                    Rolling Acres<br/>
                    <span class="italic text-gold">Golf Course</span>
                </h1>

                <p class="mt-6 max-w-xl text-lg leading-relaxed text-ivory/70">
                    The Lombardia Mutual Benefit Association Golf League.
                    Weekly competition, friendly rivalries, and a shared love of the game.
                </p>

                <div class="mt-9 flex flex-wrap gap-4">
                    <Link
                        href="/standings"
                        class="inline-flex items-center gap-2 bg-gold px-6 py-3 text-sm font-bold text-navy transition-colors hover:bg-ivory"
                    >
                        View Standings
                        <ArrowRight :size="17" />
                    </Link>

                    <Link
                        href="/schedule"
                        class="inline-flex items-center gap-2 border border-ivory/30 px-6 py-3 text-sm font-semibold text-ivory transition-colors hover:border-gold hover:text-gold"
                    >
                        League Schedule
                    </Link>
                </div>
            </div>
        </section>

        <!-- Quick stats -->
        <section class="border-b border-border bg-white">
            <div class="mx-auto grid max-w-7xl grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-border px-6">
                <div class="flex flex-col items-center gap-2 py-8 text-center md:justify-center md:gap-5">
                    <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-navy/50">
                        Season Progress
                    </p>

                    <p class="mt-2 font-mono text-4xl text-[#F3B321]">
                        {{ completedWeeks }} / {{ totalWeeks }}
                    </p>

                    <p class="mt-1 text-sm">
                        Weeks completed
                    </p>
                </div>
                <div class="flex flex-col items-center gap-2 py-8 text-center md:justify-center md:gap-5">
                    <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-navy/50">
                        First Half Leader
                    </p>

                    <p class="mt-2 font-serif text-3xl">
                        Team {{ firstHalfLeader?.number ?? '—' }}
                    </p>

                    <p class="mt-1 font-mono text-[#F3B321]">
                        {{ firstHalfLeader?.first_half_points ?? 0 }} points
                    </p>
                </div>
                <div class="flex flex-col items-center gap-2 py-8 text-center md:justify-center md:gap-5">
                    <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-navy/50">
                        Second Half Leader
                    </p>

                    <p class="mt-2 font-serif text-3xl">
                        Team {{ secondHalfLeader?.number ?? '—' }}
                    </p>

                    <p class="mt-1 font-mono text-[#F3B321]">
                        {{ secondHalfLeader?.second_half_points ?? 0 }} points
                    </p>
                </div>
            </div>
        </section>

        <!-- Standings and upcoming matches -->
        <section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
            <div class="grid gap-12 lg:grid-cols-[1.3fr_1fr]">
                <!-- Standings -->
                <div>
                    <div class="mb-7 flex items-end justify-between gap-4">
                        <div>
                            <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-red">
                                League Table
                            </p>
                            <h2 class="font-serif text-3xl font-semibold">
                                {{ currentHalf === 'first' ? 'First Half' : 'Second Half' }} Standings
                            </h2>
                        </div>

                        <Link
                            href="/standings"
                            class="flex items-center gap-1 text-sm font-semibold text-navy hover:text-red"
                        >
                            Full Table
                            <ArrowRight :size="16" />
                        </Link>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                        <table class="w-full text-left">
                            <thead class="bg-[#0B1723] text-xs uppercase tracking-wider text-white">
                                <tr>
                                    <th class="px-5 py-4">Rank</th>
                                    <th class="px-5 py-4">Team</th>
                                    <th class="px-5 py-4 text-right">Points</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="(team, index) in standings"
                                    :key="team.number"
                                    class="border-b border-gray-100 last:border-0"
                                >
                                    <td class="px-5 py-4 font-mono text-gray-500">
                                        {{ index + 1 }}
                                    </td>

                                    <td class="px-5 py-4 font-semibold text-[#0B1723]">
                                        Team {{ team.number }}
                                    </td>

                                    <td class="px-5 py-4 text-right font-mono font-semibold text-[#0B1723]">
                                        {{ team.points }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <Link
                        href="/standings"
                        class="flex gap-2 mt-5 inline-block text-sm font-semibold hover:text-gold"
                    >
                        View Full Standings <ArrowRight :size="16" />
                    </Link>
                </div>

                <!-- Upcoming matches -->
                <div>
                    <div class="mb-7">
                        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-red">
                            On the Calendar
                        </p>

                        <h2 class="font-serif text-3xl font-semibold">
                            This Week's Matches
                        </h2>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-border bg-white">
                        <div class="border-b border-border bg-navy px-6 py-4 text-ivory">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-bold">
                                    Week {{ upcomingWeek }}
                                </span>
                                <!--
                                <span class="text-xs text-ivory/60">
                                    {{ season.course }}
                                </span>
                                -->
                            </div>
                        </div>

                        <div
                            v-for="(match, index) in upcomingMatches"
                            :key="index"
                            class="flex items-center justify-between gap-3 border-b border-border px-6 py-6 last:border-b-0"
                        >
                            <span class="font-semibold text-[#0B1723]">
                                Team {{ match.team_1_number }}
                            </span>

                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                                VS
                            </span>

                            <span class="font-semibold text-[#0B1723]">
                                Team {{ match.team_2_number }}
                            </span>
                        </div>
                    </div>
                    <Link
                            href="/schedule"
                            class="flex gap-2 border-t border-border py-4 text-sm font-bold transition-colors hover:text-gold"
                        >
                        View Full Schedule
                        <ArrowRight :size="16" />
                    </Link>
                </div>
            </div>
        </section>

        <!-- Recent results -->
        <section class="bg-white py-16 md:py-20">
            <div class="mx-auto max-w-7xl px-6">
                <div class="mb-8">
                    <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-red">
                        Around the League
                    </p>

                    <h2 class="font-serif text-3xl font-semibold">
                        Recent Results
                    </h2>
                </div>

                <div class="grid gap-5 md:grid-cols-3">
                    <div
                        v-for="result in latestResults"
                        :key="result.id"
                        class="rounded-lg border border-border bg-ivory p-6"
                    >
                        <p class="mb-5 text-xs font-semibold uppercase tracking-wider text-navy/50">
                            Week {{ completedWeeks }}
                        </p>

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex-1">
                                <p class="font-semibold">Team {{ result.team_1_number }}</p>
                                <p class="mt-1 font-mono text-2xl font-bold tabular-nums">
                                    {{ result.team_1_points }}
                                </p>
                            </div>

                            <span class="font-mono text-sm text-navy/30">
                                &ndash;
                            </span>

                            <div class="flex-1 text-right">
                                <p class="font-semibold">Team {{ result.team_2_number }}</p>
                                <p class="mt-1 font-mono text-2xl font-bold tabular-nums">
                                    {{ result.team_2_points }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
