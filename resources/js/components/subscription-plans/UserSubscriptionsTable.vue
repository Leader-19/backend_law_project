<script setup lang="ts">
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { CheckCircle2, Users, XCircle } from '@lucide/vue'

interface UserSubscription {
    id: number
    status: string
    created_at: string
    user: { id: number; name: string; email: string }
    plan: { id: number; name: string; price: number; currency: string }
    payments?: Array<{ receipt_path: string | null }>
}

interface SubscriptionPage {
    data: UserSubscription[]
    current_page: number
    last_page: number
    per_page: number
    total: number
}

interface SubscriptionStats {
    total_active: number
    multi_plan_users: number
    active_counts_by_user: Record<number, number>
}

const props = defineProps<{
    subscriptions: SubscriptionPage
    subscriptionStats: SubscriptionStats
    formatPrice: (price: number | string, currency: string) => string
}>()
const statusFilter = defineModel<string>('statusFilter', { required: true })
const emit = defineEmits<{
    'status-filter': [status: string]
    'page-change': [page: number]
    approve: [id: number]
    reject: [id: number]
}>()

function initials(name: string) {
    const parts = (name ?? '').trim().split(/\s+/).filter(Boolean)
    if (!parts.length) return '?'
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
}

function userPlanCount(userId: number): number {
    return props.subscriptionStats.active_counts_by_user[userId] ?? 0
}
</script>
<template>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 p-6 dark:border-slate-800">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-white">User subscriptions</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Manage and review all user subscription records.</p>
                        </div>
                        <div class="flex items-center gap-4 text-xs">
                            <div class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                                <CheckCircle2 class="h-3.5 w-3.5 text-emerald-500" />
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ subscriptionStats.total_active }} active</span>
                            </div>
                            <div v-if="subscriptionStats.multi_plan_users > 0" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-700 dark:bg-slate-800">
                                <Users class="h-3.5 w-3.5 text-slate-400" />
                                <span class="font-semibold text-slate-700 dark:text-slate-200">
                                    {{ subscriptionStats.multi_plan_users }} multi-plan user{{ subscriptionStats.multi_plan_users > 1 ? 's' : '' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Status filter -->
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            @click="emit('status-filter', '')"
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors',
                                !statusFilter
                                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700',
                            ]"
                        >
                            All
                        </button>
                        <button
                            v-for="s in ['active', 'pending', 'cancelled', 'expired']"
                            :key="s"
                            @click="emit('status-filter', s)"
                            :class="[
                                'rounded-lg px-3 py-1.5 text-xs font-semibold capitalize transition-colors',
                                statusFilter === s
                                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700',
                            ]"
                        >
                            {{ s }}
                        </button>
                    </div>
                </div>

                <DataTable
                    :data="subscriptions.data || []"
                    :pagination="{ current_page: subscriptions.current_page, last_page: subscriptions.last_page, per_page: subscriptions.per_page, total: subscriptions.total }"
                    :columns="['user', 'plan', 'price', 'receipt', 'status', 'date', 'action']"
                    @page-change="emit('page-change', $event)"
                >
                    <template #header-user>User</template>
                    <template #header-plan>Plan</template>
                    <template #header-price>Price</template>
                    <template #header-receipt>Receipt</template>
                    <template #header-status>Status</template>
                    <template #header-date>Subscribed date</template>
                    <template #header-action>Action</template>

                    <template #user="{ item }">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white dark:bg-white dark:text-slate-900">
                                {{ initials(item.user?.name || '') }}
                            </div>
                            <div class="min-w-0">
                                <div class="truncate font-medium text-slate-900 dark:text-white">{{ item.user?.name || 'User #' + item.id }}</div>
                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ item.user?.email }}</div>
                                <span
                                    v-if="userPlanCount(item.user?.id) > 1"
                                    class="mt-1 inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    {{ userPlanCount(item.user?.id) }} plans
                                </span>
                            </div>
                        </div>
                    </template>

                    <template #plan="{ item }">
                        <span class="font-medium text-slate-900 dark:text-white">{{ item.plan?.name }}</span>
                    </template>

                    <template #price="{ item }">
                        <span class="font-medium text-slate-900 dark:text-white">{{ item.plan ? formatPrice(item.plan.price, item.plan.currency) : '-' }}</span>
                    </template>

                    <template #receipt="{ item }">
                        <a v-if="item.payments?.[0]?.receipt_path" :href="`/storage/${item.payments[0].receipt_path}`" target="_blank">
                            <img :src="`/storage/${item.payments[0].receipt_path}`" alt="Payment receipt" class="h-12 w-12 rounded-md border border-slate-200 object-cover transition hover:scale-150 hover:shadow-lg dark:border-slate-700" />
                        </a>
                        <span v-else class="text-slate-400">—</span>
                    </template>

                    <template #status="{ item }">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
                            :class="item.status === 'active'
                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'"
                        >
                            {{ item.status }}
                        </span>
                    </template>

                    <template #date="{ item }">
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ new Date(item.created_at).toLocaleDateString() }}</span>
                    </template>

                    <template #action="{ item }">
                        <div v-if="item.status === 'pending'" class="flex justify-end gap-2">
                            <button
                                @click="emit('approve', item.id)"
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" /> Approve
                            </button>
                            <button
                                @click="emit('reject', item.id)"
                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950"
                            >
                                <XCircle class="h-3.5 w-3.5" /> Reject
                            </button>
                        </div>
                        <span v-else class="block text-right text-xs text-slate-400">No action</span>
                    </template>

                    <template #empty>No active user subscriptions found yet.</template>
                </DataTable>
            </section>
</template>
