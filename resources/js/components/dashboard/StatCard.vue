<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowUpRight } from '@lucide/vue'
import type { Component } from 'vue'

withDefaults(defineProps<{
    label: string
    value: number | string
    icon: Component
    note?: string
    href?: string
}>(), {
    note: '',
    href: undefined,
})
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ label }}</p>
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                <component :is="icon" class="h-4.5 w-4.5" />
            </div>
        </div>
        <p class="mt-3 text-2xl font-semibold text-slate-900 dark:text-white">{{ value }}</p>
        <p class="mt-1 flex items-center gap-1 text-xs text-slate-500 dark:text-slate-400">
            {{ note }}
            <ArrowUpRight v-if="href" class="h-3 w-3" />
        </p>
    </component>
</template>