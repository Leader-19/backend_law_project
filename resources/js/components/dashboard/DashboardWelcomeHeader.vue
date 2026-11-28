<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Plus, Users } from '@lucide/vue'

defineProps<{
    isAdmin: boolean
    userName?: string | null
}>()
</script>
<template>
            <div
                class="flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                        {{ isAdmin ? 'Admin portal' : 'Your dashboard' }}
                    </p>
                    <h1 class="mt-1 text-2xl font-semibold text-slate-900 dark:text-white">
                        Welcome back, {{ userName || 'there' }}
                    </h1>
                    <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                        {{ isAdmin
                            ? 'Manage users, categories, documents, and subscriptions from one place.'
                            : 'Here are your assigned categories, recent items, and activity.'
                        }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Link v-if="isAdmin" href="/users"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                        <Users class="h-4 w-4" />
                        Manage users
                    </Link>
                    <Link href="/categories"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                        <Plus class="h-4 w-4" />
                        Explore categories
                    </Link>
                </div>
            </div>
</template>
