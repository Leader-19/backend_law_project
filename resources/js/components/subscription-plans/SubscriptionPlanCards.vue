<script setup lang="ts">
import { CheckCircle2, FolderTree, Pencil, Trash2 } from '@lucide/vue'

interface Plan {
    id: number
    name: string
    description: string | null
    price: number
    currency: string
    duration_days: number | null
    features: string[] | null
    is_active: boolean
}

defineProps<{ plans: Plan[]; formatPrice: (price: number | string, currency: string) => string }>()
const emit = defineEmits<{ edit: [plan: Plan]; delete: [plan: Plan] }>()
</script>
<template>
            <section class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 transition-colors hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
                >
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                {{ plan.currency }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="plan.is_active
                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                    : 'bg-slate-100 text-slate-500 dark:bg-slate-800'"
                            >
                                {{ plan.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <h2 class="mt-3 text-lg font-semibold text-slate-900 dark:text-white">{{ plan.name }}</h2>
                        <p class="mt-1 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">{{ plan.description || 'No description provided.' }}</p>

                        <div class="mt-4 flex items-baseline gap-1">
                            <span class="text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">{{ formatPrice(plan.price, plan.currency) }}</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">/ {{ plan.duration_days ? `${plan.duration_days} days` : 'lifetime' }}</span>
                        </div>

                        <ul class="mt-6 space-y-2 text-xs text-slate-600 dark:text-slate-400">
                            <li v-for="(feature, idx) in plan.features" :key="idx" class="flex items-center gap-2">
                                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500" />
                                <span>{{ feature }}</span>
                            </li>
                            <li v-if="!plan.features?.length" class="italic text-slate-400">Standard access limits</li>
                        </ul>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <a
                                :href="`/subscription-plans/${plan.id}/categories`"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                            >
                                <FolderTree class="h-3.5 w-3.5" /> Categories
                            </a>
                            <button
                                type="button"
                                @click="emit('edit', plan)"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                            >
                                <Pencil class="h-3.5 w-3.5" /> Edit
                            </button>
                        </div>
                        <button type="button" @click="emit('delete', plan)" class="inline-flex items-center gap-1 text-xs font-semibold text-red-500 hover:text-red-700">
                            <Trash2 class="h-3.5 w-3.5" /> Delete
                        </button>
                    </div>
                </div>
            </section>
</template>
