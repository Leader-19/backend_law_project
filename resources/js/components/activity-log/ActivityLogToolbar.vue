<script setup lang="ts">
import { AlertTriangle, RefreshCw, Search, Trash2, X } from '@lucide/vue'

const selectedAction = defineModel<string>('selectedAction', { required: true })
const searchQuery = defineModel<string>('searchQuery', { required: true })
defineProps<{ total: number; selectedCount: number }>()
const emit = defineEmits<{
    'health-check': []
    'delete-selected': []
    'clear-all': []
    'search-input': []
    'apply-filters': []
    'clear-filters': []
}>()
</script>
<template>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 dark:text-white">Activity Logs</h1>
                    <p class="text-sm text-slate-500">{{ total }} total entries</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        @click="emit('health-check')"
                        class="inline-flex items-center gap-2 rounded-[5px] border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-600 hover:bg-emerald-50 transition-colors dark:border-emerald-800 dark:bg-slate-900 dark:text-emerald-400"
                    >
                        <RefreshCw class="h-3.5 w-3.5" />
                        DB Health Check
                    </button>
                    <button
                        v-if="selectedCount > 0"
                        @click="emit('delete-selected')"
                        class="inline-flex items-center gap-2 rounded-[5px] bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700 transition-colors"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete ({{ selectedCount }})
                    </button>
                    <button
                        @click="emit('clear-all')"
                        class="inline-flex items-center gap-2 rounded-[5px] border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors dark:border-red-800 dark:bg-slate-900 dark:text-red-400"
                    >
                        <AlertTriangle class="h-3.5 w-3.5" />
                        Clear All
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                <div class="relative flex-1 w-full sm:max-w-xs">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        @input="emit('search-input')"
                        type="text"
                        placeholder="Search description, IP, user..."
                        class="w-full rounded-[5px] border border-slate-200 bg-white py-2 pl-9 pr-4 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    <button
                        v-if="searchQuery"
                        @click="searchQuery = ''; emit('apply-filters')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <select
                    v-model="selectedAction"
                    @change="emit('apply-filters')"
                    class="rounded-[5px] border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">All actions</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                    <option value="issue">System Issues</option>
                    <option value="health_check">Health Checks</option>
                </select>

                <button
                    v-if="selectedAction || searchQuery"
                    @click="emit('clear-filters')"
                    class="inline-flex items-center gap-1 rounded-[5px] border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-400"
                >
                    <X class="h-3.5 w-3.5" /> Clear filters
                </button>
            </div>
</template>
