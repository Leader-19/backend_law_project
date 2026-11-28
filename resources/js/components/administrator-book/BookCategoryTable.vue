<script setup lang="ts">
interface BookCategory { id: number; name: string; description: string | null; books_count: number }
interface Pagination { current_page: number; last_page: number }
interface EditingCategory { id: number | null; name: string; description: string }

defineProps<{ categories: BookCategory[]; pagination: Pagination }>()
const search = defineModel<string>('search', { required: true })
const editing = defineModel<EditingCategory>('editing', { required: true })
const emit = defineEmits<{
    filter: []
    update: []
    cancelEdit: []
    edit: [category: BookCategory]
    delete: [id: number]
    page: [page: number]
}>()
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <input v-model="search" type="text" placeholder="Search categories..."
                class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                @keyup.enter="emit('filter')" @input="emit('filter')" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Description</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Books</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <tr v-for="category in categories" :key="category.id" class="hover:bg-gray-50 transition-colors">
                        <template v-if="editing.id === category.id">
                            <td class="px-4 py-3"><input v-model="editing.name" type="text" required class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" /></td>
                            <td class="px-4 py-3"><input v-model="editing.description" type="text" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" /></td>
                            <td class="px-4 py-3 text-center text-sm text-gray-500">{{ category.books_count }}</td>
                            <td class="px-4 py-3 text-right text-sm space-x-2">
                                <button @click="emit('update')" class="text-green-600 hover:text-green-800">Save</button>
                                <button @click="emit('cancelEdit')" class="text-gray-500 hover:text-gray-700">Cancel</button>
                            </td>
                        </template>
                        <template v-else>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ category.name }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ category.description ?? '—' }}</td>
                            <td class="px-4 py-3 text-center text-sm text-gray-500">{{ category.books_count }}</td>
                            <td class="px-4 py-3 text-right text-sm space-x-2">
                                <button @click="emit('edit', category)" class="text-blue-600 hover:text-blue-800">Edit</button>
                                <button :disabled="category.books_count > 0" class="text-red-600 hover:text-red-800 disabled:opacity-40 disabled:cursor-not-allowed" @click="emit('delete', category.id)">Delete</button>
                            </td>
                        </template>
                    </tr>
                    <tr v-if="categories.length === 0">
                        <td colspan="4" class="px-4 py-12 text-center text-gray-500"><p class="text-sm">No categories yet. Create one above!</p></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="pagination.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-200 bg-gray-50">
            <p class="text-sm text-gray-600">Page {{ pagination.current_page }} of {{ pagination.last_page }}</p>
            <div class="flex gap-2">
                <button :disabled="pagination.current_page <= 1" class="px-3 py-1.5 text-sm rounded-lg bg-white border border-gray-300 disabled:opacity-40 hover:bg-gray-100" @click="emit('page', pagination.current_page - 1)">Previous</button>
                <button :disabled="pagination.current_page >= pagination.last_page" class="px-3 py-1.5 text-sm rounded-lg bg-white border border-gray-300 disabled:opacity-40 hover:bg-gray-100" @click="emit('page', pagination.current_page + 1)">Next</button>
            </div>
        </div>
    </div>
</template>
