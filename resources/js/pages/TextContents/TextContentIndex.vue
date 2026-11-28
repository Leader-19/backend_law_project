<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ref, computed } from 'vue'
import type { BreadcrumbItem } from '@/types'
import TextContentFilters from '@/components/text-contents/TextContentFilters.vue'
import TextContentTable from '@/components/text-contents/TextContentTable.vue'

interface Category {
    id: number
    title: string
}

interface TextContent {
    id: number
    title: string
    body: string
    category_id: number | null
    category?: Category | null
    created_at: string
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'អត្ថបទ', href: route('text-contents.index') },
]

const page = usePage()
const textContents = page.props.textContents as TextContent[]
const categories = page.props.categories as Category[]

// Filters (Excel-like)
const search = ref('')
const categoryFilter = ref<string | number>('')
const dateFrom = ref('')
const dateTo = ref('')

const filteredContents = computed(() => {
    return textContents.filter((item) => {
        // Search (title + body)
        const searchLower = search.value.toLowerCase().trim()
        const matchesSearch =
            !searchLower ||
            item.title.toLowerCase().includes(searchLower) ||
            (item.body && item.body.toLowerCase().includes(searchLower))

        // Category
        const matchesCategory =
            !categoryFilter.value || item.category_id === Number(categoryFilter.value)

        // Date range
        const created = new Date(item.created_at)
        const matchesFrom = !dateFrom.value || created >= new Date(dateFrom.value)
        const matchesTo = !dateTo.value || created <= new Date(dateTo.value + 'T23:59:59')

        return matchesSearch && matchesCategory && matchesFrom && matchesTo
    })
})

const clearFilters = () => {
    search.value = ''
    categoryFilter.value = ''
    dateFrom.value = ''
    dateTo.value = ''
}

const hasActiveFilters = computed(() => {
    return !!(search.value || categoryFilter.value || dateFrom.value || dateTo.value)
})

const deleteItem = (id: number) => {
    if (confirm('តើអ្នកពិតជាចង់លុបអត្ថបទនេះមែនទេ?')) {
        router.delete(route('text-contents.destroy', id))
    }
}

</script>

<template>
    <Head title="បញ្ជីអត្ថបទ" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-7xl mx-auto p-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">អត្ថបទ</h1>
                    <p class="text-sm text-gray-500 mt-1">
                        សរុប {{ filteredContents.length }} / {{ textContents.length }} អត្ថបទ
                    </p>
                </div>
                <Link
                    :href="route('text-contents.create')"
                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700"
                >
                    + បង្កើតអត្ថបទថ្មី
                </Link>
            </div>

            <TextContentFilters
                v-model:search="search"
                v-model:category="categoryFilter"
                v-model:date-from="dateFrom"
                v-model:date-to="dateTo"
                :categories="categories"
                :has-active-filters="hasActiveFilters"
                @clear="clearFilters"
            />
            <TextContentTable
                :items="filteredContents"
                :has-active-filters="hasActiveFilters"
                @delete="deleteItem"
                @clear-filters="clearFilters"
            />
        </div>
    </AppLayout>
</template>
