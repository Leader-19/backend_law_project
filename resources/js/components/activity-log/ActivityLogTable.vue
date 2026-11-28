<script setup lang="ts">
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { AlertCircle, Database, Trash2 } from '@lucide/vue'
import type { Component } from 'vue'

interface ActivityLogEntry {
    id: number
    action: string
    severity: string | null
    description: string | null
    old_data: Record<string, unknown> | null
    new_data: Record<string, unknown> | null
    ip_address: string | null
    user_agent: string | null
    created_at: string
    causer: { id: number; name: string; email: string } | null
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const props = defineProps<{
    logs: ActivityLogEntry[]
    pagination: Pagination
    actionLabel: Record<string, string>
    actionClass: Record<string, string>
    severityConfig: Record<string, { class: string; icon: Component }>
    isAllSelected: boolean
    isIssueLog: (log: ActivityLogEntry) => boolean
    formatValue: (value: unknown) => string
}>()
const selectedIds = defineModel<number[]>('selectedIds', { required: true })
const emit = defineEmits<{
    'page-change': [page: number]
    'per-page-change': [perPage: number]
    'toggle-select-all': []
    'delete-single': [id: number]
}>()
</script>
<template>
            <DataTable
                :data="logs"
                :pagination="pagination"
                :columns="['select', 'id', 'action', 'description', 'user', 'ip', 'details', 'date', 'actions']"
                @page-change="emit('page-change', $event)"
                @per-page-change="emit('per-page-change', $event)"
            >
                <template #header-select>
                    <input
                        type="checkbox"
                        :checked="isAllSelected"
                        @change="emit('toggle-select-all')"
                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                    />
                </template>
                <template #select="{ item }">
                    <input
                        v-model="selectedIds"
                        type="checkbox"
                        :value="item.id"
                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                    />
                </template>
                <template #header-id>#</template>
                <template #header-action>Action</template>
                <template #header-description>Description</template>
                <template #header-user>User</template>
                <template #header-ip>IP</template>
                <template #header-details>Details</template>
                <template #header-date>Date</template>
                <template #header-actions>Actions</template>

                <template #id="{ item }">
                    <span class="text-gray-500">{{ item.id }}</span>
                </template>

                <template #action="{ item }">
                    <div class="flex items-center gap-2">
                        <span
                            class="rounded px-2 py-1 text-xs font-medium"
                            :class="actionClass[item.action] ?? 'bg-gray-100 text-gray-700'"
                        >
                            {{ actionLabel[item.action] ?? item.action }}
                        </span>
                        <span
                            v-if="item.severity"
                            class="inline-flex items-center gap-1 rounded px-2 py-1 text-[10px] font-bold uppercase"
                            :class="severityConfig[item.severity]?.class ?? 'bg-gray-100 text-gray-600'"
                        >
                            <component :is="severityConfig[item.severity]?.icon ?? AlertCircle" class="h-3 w-3" />
                            {{ item.severity }}
                        </span>
                    </div>
                </template>

                <template #description="{ item }">
                    <div class="max-w-xs truncate">
                        <div class="flex items-center gap-2">
                            <Database v-if="isIssueLog(item)" class="h-4 w-4 text-orange-500 flex-shrink-0" />
                            <span>{{ item.description }}</span>
                        </div>
                    </div>
                </template>

                <template #user="{ item }">
                    <span class="font-medium">{{ item.causer?.name ?? 'Automated task' }}</span>
                </template>

                <template #ip="{ item }">
                    <span class="text-gray-500 text-xs">{{ item.ip_address }}</span>
                </template>

                <template #details="{ item }">
                    <div v-if="item.new_data && isIssueLog(item)" class="space-y-1 max-w-xs">
                        <div v-for="(value, key) in item.new_data" :key="'d-' + key" class="text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-400">{{ key }}:</span>
                            <span class="text-orange-600 dark:text-orange-400 ml-1">{{ formatValue(value) }}</span>
                        </div>
                    </div>
                    <div v-else-if="item.new_data" class="space-y-1 max-w-xs">
                        <div v-for="(value, key) in item.new_data" :key="'n-' + key" class="text-xs">
                            <span class="font-medium">{{ key }}</span>:
                            <span class="text-green-600">{{ formatValue(value) }}</span>
                            <span
                                v-if="item.old_data && key in item.old_data"
                                class="text-gray-400"
                            >
                                (was {{ formatValue(item.old_data[key]) }})
                            </span>
                        </div>
                    </div>
                    <div v-else-if="item.old_data" class="space-y-1 max-w-xs">
                        <div v-for="(value, key) in item.old_data" :key="'o-' + key" class="text-xs">
                            <span class="font-medium">{{ key }}</span>:
                            <span class="text-red-600 line-through">{{ formatValue(value) }}</span>
                        </div>
                    </div>
                    <span v-else class="text-gray-400">—</span>
                </template>

                <template #date="{ item }">
                    <span class="text-gray-500 text-xs whitespace-nowrap">{{ item.created_at }}</span>
                </template>

                <template #actions="{ item }">
                    <button
                        @click="emit('delete-single', item.id)"
                        class="p-1.5 rounded-lg text-red-400 hover:bg-red-50 hover:text-red-600 transition-colors dark:hover:bg-red-950"
                        title="Delete log"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </template>

                <template #empty>No activity logs found.</template>
            </DataTable>
</template>
