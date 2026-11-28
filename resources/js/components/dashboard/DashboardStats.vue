<script setup lang="ts">
import type { Component } from 'vue'
import StatCard from './StatCard.vue'

defineProps<{
    items: Array<{ key: string; label: string; value: number; icon: Component; note: string; href?: string }>
}>()
</script>
<template>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    v-for="stat in items"
                    :key="stat.key"
                    :label="stat.label"
                    :value="stat.value"
                    :icon="stat.icon"
                    :note="stat.note"
                    :href="stat.href"
                />
            </div>
</template>
