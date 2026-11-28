<script setup lang="ts">
defineProps<{ permissions: Array<{ id?: number; name: string }> }>()
</script>

<template>
    <div class="flex flex-wrap gap-1.5 max-w-lg">
        <span v-for="permission in permissions.slice(0, 4)" :key="permission.id ?? permission.name"
            class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
            {{ permission.name }}
        </span>
        <span v-if="permissions.length > 4" class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">+{{ permissions.length - 4 }} more</span>
        <span v-if="permissions.length === 0" class="text-xs text-slate-400 italic">No permissions</span>
    </div>
</template>
