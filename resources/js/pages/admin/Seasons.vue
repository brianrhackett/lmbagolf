<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';

import PublicLayout from '@/layouts/PublicLayout.vue';
import { ArrowLeft } from 'lucide-vue-next';
interface Season {
    id: number;
    year: number;
    course_name: string;
    active: boolean;
    start_date: string | null;
    end_date: string | null;
    teams_count: number;
    matches_count: number;
}

defineProps<{
    seasons: Season[];
}>();

const form = useForm({
    year: new Date().getFullYear() + 1,
    course_name: 'Rolling Acres',
});

const createSeason = () => {
    form.post('/admin/seasons', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const activateSeason = (season: Season) => {
    if (!confirm(`Make ${season.year} the active season?`)) {
        return;
    }

    router.put(`/admin/seasons/${season.id}/activate`);
};

const generateSchedule = (season: Season) => {
    if (!confirm(`Generate the ${season.year} schedule from the 2026 template?`)) {
        return;
    }

    router.post(`/admin/seasons/${season.id}/schedule`);
};
</script>

<template>
    <Head title="Manage Seasons" />

    <PublicLayout>
        <div class="bg-[#0B1723] py-12 text-white">
            <div class="mx-auto max-w-6xl px-6">
                <Link
                    href="/admin"
                    class="mb-6 flex items-center gap-2 inline-block text-sm text-white/60 hover:text-[#F3B321]"
                >
                    <ArrowLeft :size=15 /> Admin Dashboard
                </Link>
            
                <h1 class="mb-2 font-serif text-4xl">
                    Season Management
                </h1>

                <p class="mb-10">
                    Manage current and historical league seasons.
                </p>
            </div>
        </div>
        <div class="mx-auto max-w-5xl px-6 py-12">
            
            <section class="mb-10 rounded-lg border border-gray-200 bg-white p-6">
                <h2 class="mb-6 font-serif text-2xl">
                    Create Season
                </h2>

                <form
                    class="grid gap-4 md:grid-cols-[1fr_2fr_auto]"
                    @submit.prevent="createSeason"
                >
                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Year
                        </label>

                        <input
                            v-model.number="form.year"
                            type="number"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />

                        <p v-if="form.errors.year" class="mt-1 text-sm text-red-600">
                            {{ form.errors.year }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">
                            Golf Course
                        </label>

                        <input
                            v-model="form.course_name"
                            type="text"
                            class="w-full rounded-md border border-gray-300 px-4 py-2"
                        />

                        <p
                            v-if="form.errors.course_name"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.course_name }}
                        </p>
                    </div>

                    <div class="flex items-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full rounded-md bg-gold px-6 py-2.5 font-semibold text-blue disabled:opacity-50"
                        >
                            Create
                        </button>
                    </div>
                </form>
            </section>

            <section>
                <h2 class="mb-5 font-serif text-2xl">
                    League Seasons
                </h2>

                <div class="space-y-3">
                    <div
                        v-for="season in seasons"
                        :key="season.id"
                        class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 bg-white p-5"
                    >
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="font-serif text-xl font-semibold">
                                    {{ season.year }}
                                </h3>

                                <span
                                    v-if="season.active"
                                    class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800"
                                >
                                    Active
                                </span>
                            </div>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ season.course_name }}
                            </p>

                            <p class="mt-1 text-xs text-gray-400">
                                {{ season.teams_count }} teams ·
                                {{ season.matches_count }} / 60 matches
                            </p>
                        </div>

                        <div
                            v-if="!season.active"
                            class="flex gap-3"
                        >
                            <button
                                v-if="season.teams_count === 6 && season.matches_count === 0"
                                type="button"
                                class="rounded-md bg-[#0B1723] px-4 py-2 text-sm font-semibold text-white hover:bg-[#172b3d]"
                                @click="generateSchedule(season)"
                            >
                                Generate Schedule
                            </button>

                            <Link
                                :href="`/admin/seasons/${season.id}/setup`"
                                class="rounded-md border border-[#0B1723] px-4 py-2 text-sm font-semibold text-[#0B1723] hover:bg-[#0B1723] hover:text-white"
                            >
                                Set Up Season
                            </Link>

                            <button
                                v-if="season.teams_count === 6 && season.matches_count === 60"
                                type="button"
                                class="rounded-md border border-[#0B1723] px-4 py-2 text-sm font-semibold text-[#0B1723] hover:bg-[#0B1723] hover:text-white"
                                @click="activateSeason(season)"
                            >
                                Activate
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>