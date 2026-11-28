<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, ref } from 'vue'
import type { BreadcrumbItem } from '@/types'
import AdministratorBookTable from '@/components/administrator-book/AdministratorBookTable.vue'

interface Category {
    id: number
    name: string
}

interface Plan {
    id: number
    name: string
}

interface Book {
    id: number
    title: string
    name: string
    description: string | null
    file_path: string | null
    category?: Category | null
    subscriptionPlans?: Plan[]
    created_at: string
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Administrator Book', href: route('administrator-books.index') },
]

const page = usePage()
const books = (page.props.books ?? []) as Book[]
const categories = (page.props.categories ?? []) as Category[]
const pagination = page.props.pagination as Pagination
const searchProp = (page.props.search ?? '') as string
const selectedCategoryIdProp = (page.props.selectedCategoryId ?? '') as string | number

const search = ref(searchProp)
const categoryFilter = ref<string | number>(selectedCategoryIdProp)

const flashSuccess = computed(() => (page.props.flash as { success?: string })?.success)
const flashError = computed(() => (page.props.flash as { error?: string })?.error)

const submitFilter = () => {
    router.get(route('administrator-books.index'), {
        search: search.value || undefined,
        category_id: categoryFilter.value || undefined,
    }, { preserveState: true })
}

const goToPage = (pageNo: number) => {
    router.get(route('administrator-books.index'), {
        page: pageNo,
        search: search.value || undefined,
        category_id: categoryFilter.value || undefined,
    }, { preserveState: true })
}

const deleteBook = (id: number) => {
    if (confirm('Are you sure you want to delete this book?')) {
        router.delete(route('administrator-books.destroy', id))
    }
}

</script>

<template>
    <Head title="Administrator Book" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-7xl mx-auto p-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Administrator Book</h1>
                    <p class="text-sm text-gray-500 mt-1">Total {{ pagination.total }} books</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="route('administrator-book-categories.index')"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200"
                    >
                        Manage Categories
                    </Link>
                    <Link
                        :href="route('administrator-books.create')"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700"
                    >
                        + New Book
                    </Link>
                </div>
            </div>

            <!-- Flash messages -->
            <div v-if="flashSuccess" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ flashSuccess }}
            </div>
            <div v-if="flashError" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ flashError }}
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search by title or administrator name..."
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                            @keyup.enter="submitFilter"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Category</label>
                        <select
                            v-model="categoryFilter"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="submitFilter"
                        >
                            <option value="">All</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <AdministratorBookTable
                :books="books"
                :pagination="pagination"
                @delete="deleteBook"
                @page="goToPage"
            />
        </div>
    </AppLayout>
</template>
