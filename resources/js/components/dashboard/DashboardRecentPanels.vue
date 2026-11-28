<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { Activity, AlertCircle, AlertTriangle, ArrowUpRight, CheckCircle2, FileText, Search, X } from '@lucide/vue'
import { ref } from 'vue'

interface ActivityItem {
    id: number
    action: string
    description: string
    causer_name: string
    created_at: string
    severity?: string
}

interface RecentDocument {
    id: number
    doc_name: string
    category_title: string
    user_name: string
    created_at: string
}

const props = defineProps<{
    activities: ActivityItem[]
    documents: RecentDocument[]
    hasData: boolean
    initialSearch?: string
}>()

const activitySearch = ref(props.initialSearch ?? '')
let searchTimeout: ReturnType<typeof setTimeout> | null = null

function onActivitySearchInput() {
    if (searchTimeout) clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        const params: Record<string, string> = {}
        if (activitySearch.value.trim()) params.activity_search = activitySearch.value.trim()
        router.get('/dashboard', params, { preserveState: true, replace: true })
    }, 400)
}

function clearActivitySearch() {
    activitySearch.value = ''
    router.get('/dashboard', {}, { preserveState: true, replace: true })
}

function getActionClass(action: string) {
    const classes: Record<string, string> = {
        created: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
        updated: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
        deleted: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
        issue: 'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
        health_check: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    }
    return classes[action] ?? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
}

function getActionIcon(action: string) {
    if (action === 'issue') return AlertTriangle
    if (action === 'health_check') return CheckCircle2
    return Activity
}
</script>
<template>
            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Recent activity -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div
                        class="mb-4 flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <Activity class="h-5 w-5 text-slate-400" />
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Recent activity</h2>
                        </div>
                        <Link href="/activity-logs"
                            class="flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                            View all
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div class="relative mb-4">
                        <Search
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input v-model="activitySearch" @input="onActivitySearchInput" type="text"
                            placeholder="Search activities"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-9 text-sm outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-white dark:focus:ring-white" />
                        <button v-if="activitySearch" @click="clearActivitySearch"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div v-if="activities.length" class="space-y-2">
                        <div v-for="activity in activities" :key="activity.id"
                            class="flex items-center gap-3.5 rounded-xl border border-slate-100 p-3.5 dark:border-slate-800">
                            <div
                                :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', getActionClass(activity.action)]">
                                <component :is="getActionIcon(activity.action)" class="h-4 w-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                        {{ activity.description || activity.action }}
                                    </p>
                                    <span v-if="activity.severity" :class="[
                                        'inline-flex items-center rounded px-1.5 py-0.5 text-[9px] font-bold uppercase',
                                        activity.severity === 'critical'
                                            ? 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'
                                            : activity.severity === 'warning'
                                                ? 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'
                                                : 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300'
                                    ]">
                                        {{ activity.severity }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    by <span class="font-medium text-slate-700 dark:text-slate-300">{{
                                        activity.causer_name
                                        }}</span> · {{ activity.created_at }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div v-else-if="!hasData" class="py-10 text-center text-xs text-slate-400">No recent activity
                        logged.</div>
                    <div v-else class="flex flex-col items-center justify-center gap-2 py-10 text-xs text-slate-400">
                        <AlertCircle class="h-8 w-8 text-slate-300 dark:text-slate-600" />
                        <p>No recent activity to display.</p>
                    </div>
                </div>

                <!-- Recent items -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div
                        class="mb-4 flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <FileText class="h-5 w-5 text-slate-400" />
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Recent items</h2>
                        </div>
                        <Link href="/documents"
                            class="flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                            Manage all
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="documents.length" class="space-y-2">
                        <div v-for="doc in documents" :key="doc.id"
                            class="flex items-center gap-3.5 rounded-xl border border-slate-100 p-3.5 dark:border-slate-800">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                <FileText class="h-4 w-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">{{ doc.doc_name
                                    }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">{{ doc.category_title
                                        }}</span> ·
                                    by {{ doc.user_name }}
                                </p>
                            </div>
                            <Link :href="`/documents/${doc.id}`"
                                class="shrink-0 rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white">
                                <ArrowUpRight class="h-4 w-4" />
                            </Link>
                        </div>
                    </div>
                    <div v-else-if="!hasData" class="py-10 text-center text-xs text-slate-400">No category items created
                        yet.</div>
                    <div v-else class="flex flex-col items-center justify-center gap-2 py-10 text-xs text-slate-400">
                        <AlertCircle class="h-8 w-8 text-slate-300 dark:text-slate-600" />
                        <p>No recent items to display.</p>
                    </div>
                </div>
            </div>
</template>
