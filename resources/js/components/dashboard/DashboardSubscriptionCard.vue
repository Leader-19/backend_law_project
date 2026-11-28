<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { CreditCard } from '@lucide/vue'

interface Plan {
    name: string
}

interface DocumentUsage {
    used: number
    limit: number | null
    remaining: number | null
    percentage: number
    at_limit: boolean
}

defineProps<{
    plan?: Plan | null
    isActive: boolean
    documentUsage?: DocumentUsage | null
}>()
</script>
<template>
            <div 
                class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-white dark:bg-white dark:text-slate-900">
                            <CreditCard class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white">
                                {{ plan ? plan.name : 'No active plan' }}
                            </h3>
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                {{ isActive ? 'Active subscription' : 'Free plan included' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <div v-if="documentUsage" class="hidden text-right sm:block">
                            <p class="text-xs text-slate-500 dark:text-slate-400">Document usage</p>
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ documentUsage.used }} / {{ documentUsage.limit ?? '∞' }}
                            </p>
                        </div>
                        <Link href="/subscription"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">
                            {{ documentUsage?.at_limit ? 'Upgrade plan' : 'Manage plan' }}
                        </Link>
                    </div>
                </div>
                <div v-if="documentUsage" class="mt-5">
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full transition-all duration-300"
                            :class="documentUsage.at_limit ? 'bg-red-500' : 'bg-slate-900 dark:bg-white'"
                            :style="{ width: `${documentUsage.percentage}%` }"></div>
                    </div>
                    <p class="mt-2 text-xs"
                        :class="documentUsage.at_limit ? 'font-semibold text-red-600' : 'text-slate-500 dark:text-slate-400'">
                        {{ documentUsage.at_limit
                            ? "You've reached your document limit. Upgrade your plan to add more."
                            : documentUsage.remaining === null
                                ? 'Unlimited documents available.'
                                : `${documentUsage.remaining} documents remaining`
                        }}
                    </p>
                </div>
            </div>
</template>
