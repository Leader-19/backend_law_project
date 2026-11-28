<script setup lang="ts">
const props = defineProps<{ currentStatus: string; selectedCount: number }>()
const emit = defineEmits<{ filter: [status: string]; approve: []; reject: [] }>()

const statuses = ['pending', 'approved', 'rejected', 'inactive', 'all']
</script>

<template>
    <div class="flex gap-2 mb-6 flex-wrap">
        <button
            v-for="status in statuses"
            :key="status"
            @click="emit('filter', status)"
            :class="[
                'px-4 py-2 text-sm rounded-lg capitalize transition',
                currentStatus === status ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
            ]"
        >{{ status }}</button>
    </div>

    <div v-if="selectedCount > 0 && currentStatus === 'pending'" class="flex gap-2 mb-4">
        <button @click="emit('approve')" class="px-3 py-1 text-sm bg-green-600 text-white rounded hover:bg-green-700">
            Approve {{ selectedCount }}
        </button>
        <button @click="emit('reject')" class="px-3 py-1 text-sm bg-red-600 text-white rounded hover:bg-red-700">
            Reject {{ selectedCount }}
        </button>
    </div>
</template>
