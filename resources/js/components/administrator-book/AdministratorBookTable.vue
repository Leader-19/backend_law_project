<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

interface Book {
    id: number
    title: string
    name: string
    file_path: string | null
    category?: { id: number; name: string } | null
    subscriptionPlans?: Array<{ id: number; name: string }>
    created_at: string
}
interface Pagination { current_page: number; last_page: number }

defineProps<{ books: Book[]; pagination: Pagination }>()
const emit = defineEmits<{ delete: [id: number]; page: [page: number] }>()

function formatDate(date: string) {
    return new Date(date).toLocaleDateString('en-GB', { year: 'numeric', month: 'short', day: 'numeric' })
}
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Title</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Administrator Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Plans</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Created</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <tr v-for="book in books" :key="book.id" class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3">
                            <Link :href="route('administrator-books.show', book.id)" class="text-sm font-medium text-blue-600 hover:text-blue-800">{{ book.title }}</Link>
                            <span v-if="!book.file_path" class="ml-1 text-xs text-gray-400">(no file)</span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ book.name }}</td>
                        <td class="px-4 py-3">
                            <span v-if="book.category" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">{{ book.category.name }}</span>
                            <span v-else class="text-xs text-gray-400">—</span>
                        </td>
                        <td class="px-4 py-3">
                            <span v-for="plan in (book.subscriptionPlans ?? [])" :key="plan.id" class="inline-flex items-center px-2 py-0.5 mr-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700">{{ plan.name }}</span>
                            <span v-if="(book.subscriptionPlans ?? []).length === 0" class="text-xs text-gray-400">All plans</span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ formatDate(book.created_at) }}</td>
                        <td class="px-4 py-3 text-right text-sm space-x-2">
                            <a v-if="book.file_path" :href="route('administrator-books.read', book.id)" class="text-green-600 hover:text-green-800">Read</a>
                            <Link :href="route('administrator-books.edit', book.id)" class="text-blue-600 hover:text-blue-800">Edit</Link>
                            <button @click="emit('delete', book.id)" class="text-red-600 hover:text-red-800">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="books.length === 0">
                        <td colspan="6" class="px-4 py-12 text-center text-gray-500"><p class="text-sm">No books found. Create your first book!</p></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="pagination.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-200 bg-gray-50">
            <p class="text-sm text-gray-600">Page {{ pagination.current_page }} of {{ pagination.last_page }}</p>
            <div class="flex gap-2">
                <button :disabled="pagination.current_page <= 1" @click="emit('page', pagination.current_page - 1)" class="px-3 py-1.5 text-sm rounded-lg bg-white border border-gray-300 disabled:opacity-40 hover:bg-gray-100">Previous</button>
                <button :disabled="pagination.current_page >= pagination.last_page" @click="emit('page', pagination.current_page + 1)" class="px-3 py-1.5 text-sm rounded-lg bg-white border border-gray-300 disabled:opacity-40 hover:bg-gray-100">Next</button>
            </div>
        </div>
    </div>
</template>
