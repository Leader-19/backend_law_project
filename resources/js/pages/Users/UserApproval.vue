<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { UserCheck } from '@lucide/vue'
import { ref } from 'vue'
import { type BreadcrumbItem } from '@/types'
import UserApprovalTable from '@/components/users/UserApprovalTable.vue'
import UserApprovalToolbar from '@/components/users/UserApprovalToolbar.vue'

interface User {
    id: number
    name: string
    email: string
    status: string
    created_at: string
    roles: Array<{ name: string }>
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'User Approvals', href: '/user-approvals' },
]

const props = defineProps<{
    users: { data: User[] } & Pagination
    currentStatus: string
}>()

const selectedIds = ref<number[]>([])
const rejectReason = ref<string>('')
const rejectingId = ref<number | null>(null)

function approveUser(id: number) {
    router.post(route('user-approvals.approve', id))
}

function openRejectDialog(id: number) {
    rejectingId.value = id
    rejectReason.value = ''
}

function confirmReject() {
    if (rejectingId.value) {
        router.post(route('user-approvals.reject', rejectingId.value), {
            rejection_reason: rejectReason.value,
        })
        rejectingId.value = null
        rejectReason.value = ''
    }
}

function deactivateUser(id: number) {
    if (confirm('Deactivate this user?')) {
        router.post(route('user-approvals.deactivate', id))
    }
}

function activateUser(id: number) {
    router.post(route('user-approvals.activate', id))
}

function filterByStatus(status: string) {
    router.get(route('user-approvals.index'), { status }, { preserveState: true })
}

function bulkApprove() {
    if (selectedIds.value.length === 0) return
    if (!confirm(`Approve ${selectedIds.value.length} users?`)) return

    router.post(route('user-approvals.bulk-approve'), { ids: selectedIds.value }, {
        onSuccess: () => { selectedIds.value = [] }
    })
}

function bulkReject() {
    if (selectedIds.value.length === 0) return
    if (!confirm(`Reject ${selectedIds.value.length} users?`)) return

    router.post(route('user-approvals.bulk-reject'), { ids: selectedIds.value }, {
        onSuccess: () => { selectedIds.value = [] }
    })
}

function changePage(page: number) {
    router.get(route('user-approvals.index'), { status: props.currentStatus, page }, { preserveState: true })
}
</script>

<template>
    <Head title="User Approvals" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-3">
            <div class="flex items-center gap-3 mb-6">
                <UserCheck class="w-6 h-6 text-blue-600" />
                <h1 class="text-2xl font-bold text-gray-900">User Approvals</h1>
            </div>

            <UserApprovalToolbar
                :current-status="currentStatus"
                :selected-count="selectedIds.length"
                @filter="filterByStatus"
                @approve="bulkApprove"
                @reject="bulkReject"
            />
            <UserApprovalTable
                v-model:selected-ids="selectedIds"
                :users="users"
                :current-status="currentStatus"
                @approve="approveUser"
                @reject="openRejectDialog"
                @deactivate="deactivateUser"
                @activate="activateUser"
                @page="changePage"
            />

            <!-- Reject Dialog -->
            <div v-if="rejectingId" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
                <div class="bg-white rounded-lg p-6 w-full max-w-md">
                    <h3 class="text-lg font-semibold mb-4">Reject User</h3>
                    <textarea
                        v-model="rejectReason"
                        rows="3"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-4"
                        placeholder="Reason for rejection (optional)..."
                    ></textarea>
                    <div class="flex justify-end gap-2">
                        <button @click="rejectingId = null" class="px-4 py-2 text-sm bg-gray-100 rounded hover:bg-gray-200">
                            Cancel
                        </button>
                        <button @click="confirmReject" class="px-4 py-2 text-sm bg-red-600 text-white rounded hover:bg-red-700">
                            Reject
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
