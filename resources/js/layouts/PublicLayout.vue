
<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

const navigation = [
    { label: 'Home', href: '/' },
    { label: 'Standings', href: '/standings' },
    { label: 'Schedule', href: '/schedule' },
    { label: 'Players', href: '/players' },
];
</script>

<template>
    <div class="flex min-h-screen flex-col bg-ivory font-sans text-navy">
        <!-- Italian tricolor -->
        <div class="flex h-1.5">
            <div class="flex-1 bg-italian-green"></div>
            <div class="flex-1 bg-white"></div>
            <div class="flex-1 bg-italian-red"></div>
        </div>

        <!-- Header -->
        <header class="bg-navy text-ivory">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-6 px-6 py-6">
                <!-- Branding -->
                <Link href="/" class="flex items-center gap-4">
                    <div class="flex size-14 items-center justify-center rounded-full border-1 border-gold">
                        <img src="/lmba-logo.png" />
                    </div>

                    <div>
                        <div class="font-logo text-2xl font-bold tracking-wide">
                            L.M.B.A.
                        </div>

                        <div class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">
                            Golf League
                        </div>
                    </div>
                </Link>

                <!-- Navigation -->
                <nav aria-label="Main navigation" class="flex flex-wrap items-center gap-6">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="text-sm font-semibold uppercase tracking-wider transition-colors hover:text-gold"
                        :class="{
                            'text-gold': $page.url.split('?')[0] === item.href,
                        }"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>
        </header>

        <!-- Page content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="bg-navy text-ivory">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-6 px-6 py-10">
                <div>
                    <div class="font-logo text-lg font-bold">
                        L.M.B.A.
                    </div>

                    <p class="mt-2 text-sm text-ivory/60">
                        Lombardia Mutual Benefit Association
                    </p>
                </div>

                <div class="text-sm text-ivory/60">
                    New Galilee, Pennsylvania
                </div>
            </div>

            <div class="border-t border-white/10 px-6 py-4 text-center text-xs text-ivory/50">
                LMBA Golf League
            </div>
        </footer>
    </div>
</template>
