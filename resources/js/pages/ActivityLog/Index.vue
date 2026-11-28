<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { AlertTriangle, AlertCircle, Info } from '@lucide/vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import ActivityLogTable from '@/components/activity-log/ActivityLogTable.vue';
import ActivityLogToolbar from '@/components/activity-log/ActivityLogToolbar.vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Activity Logs', href: '/activity-logs' },
];

const actionLabel: Record<string, string> = {
    created: 'Created',
    updated: 'Updated',
    deleted: 'Deleted',
    issue: 'System Issue',
    health_check: 'Health Check',
};

const actionClass: Record<string, string> = {
    created: 'bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-300',
    updated: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
    deleted: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
    issue: 'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
    health_check: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
};

const severityConfig: Record<string, { class: string; icon: any }> = {
    critical: {
        class: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300 border border-red-200 dark:border-red-800',
        icon: AlertCircle,
    },
    warning: {
        class: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800',
        icon: AlertTriangle,
    },
    info: {
        class: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300 border border-blue-200 dark:border-blue-800',
        icon: Info,
    },
};

const props = defineProps<{
    logs: Array<{
        id: number;
        action: string;
        severity: string | null;
        description: string | null;
        old_data: Record<string, unknown> | null;
        new_data: Record<string, unknown> | null;
        ip_address: string | null;
        user_agent: string | null;
        created_at: string;
        causer: { id: number; name: string; email: string } | null;
    }>;
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters: {
        action: string | null;
        search: string | null;
        user_id: string | null;
    };
}>();

const selectedAction = ref<string>(props.filters?.action ?? '');
const searchQuery = ref<string>(props.filters?.search ?? '');
const selectedIds = ref<number[]>([]);

const isAllSelected = computed(() =>
    props.logs.length > 0 && props.logs.every(log => selectedIds.value.includes(log.id))
);

const isDeleteOpen = ref(false);
const isClearAllOpen = ref(false);
const deleteTarget = ref<string>('');

function formatValue(value: unknown): string {
    if (value === null) return 'null';
    if (typeof value === 'boolean') return value ? 'true' : 'false';
    if (typeof value === 'object') return JSON.stringify(value);
    return String(value);
}

function applyFilters() {
    const params: Record<string, string> = {};
    if (selectedAction.value) params.action = selectedAction.value;
    if (searchQuery.value.trim()) params.search = searchQuery.value.trim();
    router.get('/activity-logs', params, {
        preserveState: true,
        replace: true,
    });
}

function clearFilters() {
    selectedAction.value = '';
    searchQuery.value = '';
    router.get('/activity-logs', {}, { preserveState: true, replace: true });
}

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
function onSearchInput() {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 400);
}

function toggleSelectAll() {
    if (isAllSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = props.logs.map(log => log.id);
    }
}

function deleteSingle(id: number) {
    deleteTarget.value = 'single';
    selectedIds.value = [id];
    isDeleteOpen.value = true;
}

function deleteSelected() {
    if (selectedIds.value.length === 0) return;
    deleteTarget.value = 'bulk';
    isDeleteOpen.value = true;
}

function confirmDelete() {
    if (deleteTarget.value === 'clear') {
        router.delete('/activity-logs/clear', {
            onFinish: () => {
                isClearAllOpen.value = false;
                selectedIds.value = [];
            },
        });
    } else if (deleteTarget.value === 'bulk') {
        router.delete('/activity-logs/bulk', {
            data: { ids: selectedIds.value },
            onFinish: () => {
                isDeleteOpen.value = false;
                selectedIds.value = [];
            },
        });
    } else if (deleteTarget.value === 'single' && selectedIds.value.length === 1) {
        router.delete(`/activity-logs/${selectedIds.value[0]}`, {
            onFinish: () => {
                isDeleteOpen.value = false;
                selectedIds.value = [];
            },
        });
    }
}

function confirmClearAll() {
    deleteTarget.value = 'clear';
    isClearAllOpen.value = true;
}

function changePage(page: number) {
    if (page < 1 || page > props.pagination.last_page) return;
    const params: Record<string, string | number> = { page, per_page: props.pagination.per_page };
    if (selectedAction.value) params.action = selectedAction.value;
    if (searchQuery.value.trim()) params.search = searchQuery.value.trim();
    router.get('/activity-logs', params, { preserveState: true });
}

function changePerPage(perPage: number) {
    const params: Record<string, string | number> = { per_page: perPage, page: 1 };
    if (selectedAction.value) params.action = selectedAction.value;
    if (searchQuery.value.trim()) params.search = searchQuery.value.trim();
    router.get('/activity-logs', params, { preserveState: true });
}

function runHealthCheck() {
    router.get('/activity-logs/health-check', {}, {
        preserveState: true,
        replace: true,
    });
}

function isIssueLog(log: any) {
    return log.action === 'issue' || log.action === 'health_check';
}
</script>

<template>
    <Head title="Activity Logs" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-[5px] p-4">
            <ActivityLogToolbar
                v-model:selected-action="selectedAction"
                v-model:search-query="searchQuery"
                :total="props.pagination.total"
                :selected-count="selectedIds.length"
                @health-check="runHealthCheck"
                @delete-selected="deleteSelected"
                @clear-all="confirmClearAll"
                @search-input="onSearchInput"
                @apply-filters="applyFilters"
                @clear-filters="clearFilters"
            />

            <ActivityLogTable
                v-model:selected-ids="selectedIds"
                :logs="props.logs"
                :pagination="props.pagination"
                :action-label="actionLabel"
                :action-class="actionClass"
                :severity-config="severityConfig"
                :is-all-selected="isAllSelected"
                :is-issue-log="isIssueLog"
                :format-value="formatValue"
                @page-change="changePage"
                @per-page-change="changePerPage"
                @toggle-select-all="toggleSelectAll"
                @delete-single="deleteSingle"
            />

            <!-- Delete Confirmation Modal -->
            <ConfirmModal
                :open="isDeleteOpen"
                title="Delete Activity Log(s)"
                :description="deleteTarget === 'clear'
                    ? 'Are you sure you want to clear ALL activity logs? This action cannot be undone.'
                    : `Are you sure you want to delete ${selectedIds.length} selected log(s)? This action cannot be undone.`"
                confirm-label="Delete"
                @confirm="confirmDelete"
                @update:open="isDeleteOpen = $event"
            />

            <!-- Clear All Confirmation Modal -->
            <ConfirmModal
                :open="isClearAllOpen"
                title="Clear All Activity Logs"
                description="Are you sure you want to delete ALL activity logs? This action cannot be undone and will permanently remove all audit history."
                confirm-label="Clear All"
                @confirm="confirmClearAll"
                @update:open="isClearAllOpen = $event"
            />
        </div>
    </AppLayout>
</template>
