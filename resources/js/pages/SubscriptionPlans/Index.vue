<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
// import { CreditCard, Plus } from '@lucide/vue'
import { CreditCard, Plus } from '@lucide/vue'
import FormModal from './FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import SubscriptionPlanCards from '@/components/subscription-plans/SubscriptionPlanCards.vue'
import UserSubscriptionsTable from '@/components/subscription-plans/UserSubscriptionsTable.vue'

interface Plan {
    id: number
    name: string
    slug: string
    description: string | null
    price: number
    currency: string
    duration_days: number | null
    features: string[] | null
    max_categories: number | null
    max_documents: number | null
    max_storage_mb: number | null
    is_active: boolean
}

interface UserSubscription {
    id: number
    status: string
    starts_at: string
    ends_at: string | null
    created_at: string
    user: { id: number; name: string; email: string }
    plan: { id: number; name: string; price: number; currency: string }
}

const props = defineProps<{
    plans: Plan[]
    subscriptions: {
        data: UserSubscription[]
        current_page: number
        last_page: number
        per_page: number
        total: number
    }
    categories: Array<{ id: number; title: string; parent_id: number | null }>
    currencies: Array<{ code: string; symbol: string; name: string }>
    subscriptionStats: {
        total_active: number
        multi_plan_users: number
        active_counts_by_user: Record<number, number>
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subscription Plans', href: '/subscription-plans' },
]

const isModalOpen = ref(false)
const selectedPlan = ref<Plan | null>(null)

const isDeleteOpen = ref(false)
const deletingPlan = ref<Plan | null>(null)

function openCreateModal() {
    selectedPlan.value = null
    isModalOpen.value = true
}

function openEditModal(plan: Plan) {
    selectedPlan.value = plan
    isModalOpen.value = true
}

function confirmDeletePlan(plan: Plan) {
    deletingPlan.value = plan
    isDeleteOpen.value = true
}

function approveSubscription(id: number) {
    router.post(`/subscription-payments/${id}/approve`, {}, { preserveScroll: true })
}

function rejectSubscription(id: number) {
    router.post(`/subscription-payments/${id}/reject`, {}, { preserveScroll: true })
}
function deletePlan() {
    if (!deletingPlan.value) return
    router.delete(`/subscription-plans/${deletingPlan.value.id}`, {
        onSuccess: () => {
            isDeleteOpen.value = false
            deletingPlan.value = null
        },
    })
}

function formatPrice(price: number | string, currency: string) {
    const symbolMap: Record<string, string> = {
        USD: '$',
        KHR: '៛',
        THB: '฿',
    }
    const symbol = symbolMap[currency] || currency
    const numericPrice = typeof price === 'number' ? price : parseFloat(String(price))
    if (currency === 'KHR') {
        return `${numericPrice.toLocaleString()} ${symbol}`
    }
    return `${symbol}${numericPrice.toFixed(2)}`
}

const statusFilter = ref<string>('')

function applyStatusFilter(status: string) {
    statusFilter.value = status
    const params: Record<string, string> = {}
    if (status) params.status = status
    router.get('/subscription-plans', params, { preserveState: true, preserveScroll: true })
}

function changeSubscriptionPage(page: number) {
    if (page < 1 || page > props.subscriptions.last_page) return
    const params: Record<string, string | number> = { page }
    if (statusFilter.value) params.status = statusFilter.value
    router.get('/subscription-plans', params, { preserveState: true, preserveScroll: true })
}

</script>

<template>
    <Head title="Subscription Plans" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="mx-auto w-full max-w-none space-y-8 p-4 sm:p-6 lg:p-8">
            <!-- Header -->
            <section class="flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div class="flex items-center gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900">
                        <CreditCard class="h-5 w-5" />
                    </div>
                    <div>
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Subscription plans</h1>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                            Manage membership tiers, pricing currencies, and user subscriptions.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                >
                    <Plus class="h-4 w-4" />
                    New plan
                </button>
            </section>

            <SubscriptionPlanCards :plans="props.plans" :format-price="formatPrice" @edit="openEditModal" @delete="confirmDeletePlan" />

                        <UserSubscriptionsTable
                v-model:status-filter="statusFilter"
                :subscriptions="props.subscriptions"
                :subscription-stats="props.subscriptionStats"
                :format-price="formatPrice"
                @status-filter="applyStatusFilter"
                @page-change="changeSubscriptionPage"
                @approve="approveSubscription"
                @reject="rejectSubscription"
            />
            <!-- Modals -->
            <FormModal
                :open="isModalOpen"
                :plan="selectedPlan"
                :currencies="currencies"
                :categories="categories"
                @update:open="isModalOpen = $event"
            />

            <ConfirmModal
                :open="isDeleteOpen"
                title="Delete subscription plan"
                :description="`Are you sure you want to delete ${deletingPlan?.name}? This can't be undone.`"
                confirm-label="Delete"
                @confirm="deletePlan"
                @update:open="isDeleteOpen = $event"
            />
        </main>
    </AppLayout>
</template>
