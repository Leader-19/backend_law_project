<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

interface TextContent {
    id: number
    title: string
    created_at: string
    category?: { id: number; title: string } | null
}

defineProps<{ items: TextContent[]; hasActiveFilters: boolean }>()
const emit = defineEmits<{ delete: [id: number]; clearFilters: [] }>()

function formatDate(dateString: string) {
    return new Date(dateString).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'short', day: 'numeric',
    })
}
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ចំណងជើង</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ប្រភេទ</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ថ្ងៃបង្កើត</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">សកម្មភាព</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3">
                            <Link :href="route('text-contents.show', item.id)" class="text-sm font-medium text-blue-600 hover:text-blue-800">{{ item.title }}</Link>
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="item.category" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">{{ item.category.title }}</span>
                            <span v-else class="text-xs text-gray-400">—</span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ formatDate(item.created_at) }}</td>
                        <td class="px-4 py-3 text-right text-sm space-x-2">
                            <Link :href="route('text-contents.show', item.id)" class="text-gray-600 hover:text-gray-900">មើល</Link>
                            <Link :href="route('text-contents.edit', item.id)" class="text-blue-600 hover:text-blue-800">កែ</Link>
                            <button @click="emit('delete', item.id)" class="text-red-600 hover:text-red-800">លុប</button>
                        </td>
                    </tr>
                    <tr v-if="items.length === 0">
                        <td colspan="4" class="px-4 py-12 text-center text-gray-500">
                            <p class="text-sm">មិនមានអត្ថបទណាមួយត្រូវនឹងតម្រងនេះទេ</p>
                            <button v-if="hasActiveFilters" @click="emit('clearFilters')" class="mt-2 text-sm text-blue-600 hover:underline">សម្អាតតម្រង</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
