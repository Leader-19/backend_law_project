<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, reactive, ref } from 'vue'
import type { BreadcrumbItem } from '@/types'
import BookCategoryTable from '@/components/administrator-book/BookCategoryTable.vue'

interface BookCategory {
    id: number
    name: string
    description: string | null
    books_count: number
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Administrator Book', href: route('administrator-books.index') },
    { title: 'Categories', href: route('administrator-book-categories.index') },
]

const page = usePage()
const categories = (page.props.categories ?? []) as BookCategory[]
const pagination = page.props.pagination as Pagination
const searchProp = (page.props.search ?? '') as string

const search = ref(searchProp)
const editing = reactive<{ id: number | null; name: string; description: string }>({
    id: null,
    name: '',
    description: '',
})

const flashSuccess = computed(() => (page.props.flash as { success?: string })?.success)
const flashError = computed(() => (page.props.flash as { error?: string })?.error)

const createForm = reactive({ name: '', description: '' })

const submitFilter = () => {
    router.get(route('administrator-book-categories.index'), {
        search: search.value || undefined,
    }, { preserveState: true })
}

const createCategory = () => {
    router.post(route('administrator-book-categories.store'), {
        name: createForm.name,
        description: createForm.description,
    }, {
        onSuccess: () => {
            createForm.name = ''
            createForm.description = ''
        },
    })
}

const startEdit = (cat: BookCategory) => {
    editing.id = cat.id
    editing.name = cat.name
    editing.description = cat.description ?? ''
}

const cancelEdit = () => {
    editing.id = null
    editing.name = ''
    editing.description = ''
}

const updateCategory = () => {
    if (editing.id === null) return
    router.put(route('administrator-book-categories.update', editing.id), {
        name: editing.name,
        description: editing.description,
    }, {
        onSuccess: cancelEdit,
    })
}

const deleteCategory = (id: number) => {
    if (confirm('Delete this category? (Categories with books cannot be deleted)' )) {
        router.delete(route('administrator-book-categories.destroy', id))
    }
}

const goToPage = (pageNo: number) => {
    router.get(route('administrator-book-categories.index'), {
        page: pageNo,
        search: search.value || undefined,
    }, { preserveState: true })
}
</script>

<template>
    <Head title="Administrator Book Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-5xl mx-auto p-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Book Categories</h1>
                    <p class="text-sm text-gray-500 mt-1">Total {{ pagination.total }} categories</p>
                </div>
                <Link
                    :href="route('administrator-books.index')"
                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200"
                >
                    ← Back to books
                </Link>
            </div>

            <!-- Flash messages -->
            <div v-if="flashSuccess" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ flashSuccess }}
            </div>
            <div v-if="flashError" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ flashError }}
            </div>

            <!-- Create -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
                <h2 class="text-sm font-semibold text-gray-700 mb-3">New Category</h2>
                <form class="flex flex-col sm:flex-row gap-3" @submit.prevent="createCategory">
                    <input
                        v-model="createForm.name"
                        type="text"
                        required
                        placeholder="Category name"
                        class="flex-1 rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <input
                        v-model="createForm.description"
                        type="text"
                        placeholder="Description (optional)"
                        class="flex-1 rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <button
                        type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700"
                    >
                        + Add
                    </button>
                </form>
            </div>

            <BookCategoryTable
                v-model:search="search"
                v-model:editing="editing"
                :categories="categories"
                :pagination="pagination"
                @filter="submitFilter"
                @edit="startEdit"
                @update="updateCategory"
                @cancel-edit="cancelEdit"
                @delete="deleteCategory"
                @page="goToPage"
            />
        </div>
    </AppLayout>
</template>
