<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from '@lucide/vue'
import type { Component } from 'vue'

defineProps<{
    items: Array<{ key: string; label: string; count: number; href: string; cta: string; icon: Component }>
}>()
</script>
<template>
            <div v-if="items.length" class="space-y-2">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Needs attention</h2>
                <Link v-for="item in items" :key="item.key" :href="item.href"
                    class="flex items-center gap-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 transition-colors hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/40 dark:hover:bg-amber-950/70">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300">
                        <component :is="item.icon" class="h-4.5 w-4.5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-amber-900 dark:text-amber-100">
                            <span class="font-bold">{{ item.count }}</span> {{ item.label }}
                        </p>
                    </div>
                    <span
                        class="flex shrink-0 items-center gap-1 text-sm font-semibold text-amber-700 dark:text-amber-300">
                        {{ item.cta }}
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </span>
                </Link>
            </div>
</template>
