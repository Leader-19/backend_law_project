<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Eye, Pencil, Trash2 } from '@lucide/vue'
import { route } from 'ziggy-js'
import { can } from '@/lib/can'

defineProps<{ role: { id: number; name: string } }>()
const emit = defineEmits<{ delete: [id: number, name: string] }>()
</script>

<template>
    <div class="flex items-center justify-end gap-2">
        <Link :href="route('roles.show', role.id)" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 transition-colors" title="View Role">
            <Eye class="h-4 w-4" />
        </Link>
        <Link v-if="can('roles.edit')" :href="route('roles.edit', role.id)" class="rounded-lg p-2 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/50 transition-colors" title="Edit Role">
            <Pencil class="h-4 w-4" />
        </Link>
        <button v-if="can('roles.delete')" type="button" @click="emit('delete', role.id, role.name)" class="rounded-lg p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-950/50 transition-colors" title="Delete Role">
            <Trash2 class="h-4 w-4" />
        </button>
    </div>
</template>
