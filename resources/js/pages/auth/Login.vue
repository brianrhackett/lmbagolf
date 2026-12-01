
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, LockKeyhole } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Sign In | LMBA Golf League" />

    <main
        class="flex min-h-screen flex-col items-center justify-center bg-[#0B1723] px-4 py-12"
    >
        <!-- Branding -->
        <div class="mb-10 text-center">
            <div
                class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full border-1 border-[#F3B321]"
            >
                <span
                    class="font-[family-name:var(--font-display)] text-2xl font-bold text-[#F3B321]"
                >
                    <img src="/lmba-logo.png" />
                </span>
            </div>

            <p
                class="mb-2 text-xs font-semibold uppercase tracking-[0.3em] text-[#F3B321]"
            >
                Lombardia Mutual Benefit Association
            </p>

            <h1
                class="font-[family-name:var(--font-serif)] text-4xl text-[#F5F2EA]"
            >
                Golf League
            </h1>
        </div>

        <!-- Login Card -->
        <div
            class="w-full max-w-md rounded-xl bg-[#F5F2EA] p-8 shadow-2xl sm:p-10"
        >
            <div class="mb-8 text-center">
                <div
                    class="mx-auto mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-[#0B1723]/5"
                >
                    <LockKeyhole
                        :size="20"
                        class="text-[#0B1723]"
                        :stroke-width="1.75"
                    />
                </div>

                <h2
                    class="font-[family-name:var(--font-serif)] text-3xl text-[#0B1723]"
                >
                    Welcome Back
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Sign in to manage the golf league.
                </p>
            </div>

            <!-- Status -->
            <div
                v-if="status"
                class="mb-6 rounded-md bg-green-50 px-4 py-3 text-sm text-green-800"
            >
                {{ status }}
            </div>

            <!-- Form -->
            <form
                class="space-y-6"
                @submit.prevent="submit"
            >
                <div>
                    <label
                        for="email"
                        class="mb-2 block text-sm font-semibold text-[#0B1723]"
                    >
                        Email Address
                    </label>

                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="you@example.com"
                        class="block w-full rounded-md border border-slate-300 bg-white px-4 py-3 text-sm text-[#0B1723] outline-none transition focus:border-[#F3B321] focus:ring-2 focus:ring-[#F3B321]/30"
                    />

                    <InputError
                        :message="form.errors.email"
                        class="mt-2"
                    />
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label
                            for="password"
                            class="text-sm font-semibold text-[#0B1723]"
                        >
                            Password
                        </label>

                        <a
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-xs font-semibold text-[#0B1723] underline-offset-4 hover:underline"
                        >
                            Forgot password?
                        </a>
                    </div>

                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="block w-full rounded-md border border-slate-300 bg-white px-4 py-3 text-sm text-[#0B1723] outline-none transition focus:border-[#F3B321] focus:ring-2 focus:ring-[#F3B321]/30"
                    />

                    <InputError
                        :message="form.errors.password"
                        class="mt-2"
                    />
                </div>

                <label
                    class="flex cursor-pointer items-center gap-3 text-sm text-slate-600"
                >
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 accent-[#0B1723]"
                    />

                    Remember me
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex w-full items-center justify-center gap-2 rounded-md bg-[#F3B321] px-5 py-3.5 text-sm font-bold uppercase tracking-wider text-[#0B1723] transition hover:bg-[#e4a518] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <LoaderCircle
                        v-if="form.processing"
                        :size="18"
                        class="animate-spin"
                    />

                    {{ form.processing ? 'Signing In...' : 'Sign In' }}
                </button>
            </form>
        </div>

        <!-- Footer -->
        <div class="mt-10 text-center">
            <div class="mb-5 flex justify-center gap-1">
                <span class="h-1 w-8 bg-[#008C45]"></span>
                <span class="h-1 w-8 bg-[#F5F2EA]"></span>
                <span class="h-1 w-8 bg-[#CD212A]"></span>
            </div>

            <p class="text-xs text-slate-400">
                Lombardia Mutual Benefit Association
            </p>

            <p class="mt-1 text-xs text-slate-500">
                New Galilee, Pennsylvania
            </p>
        </div>
    </main>
</template>
