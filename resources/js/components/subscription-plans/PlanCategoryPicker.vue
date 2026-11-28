<script setup lang="ts">
import { computed, ref } from 'vue'
import { Check, Search, X } from '@lucide/vue'

interface Category {
    id: number
    title: string
    parent_id: number | null
}

const props = defineProps<{ categories: Category[] }>()
const selectedIds = defineModel<number[]>({ required: true })
const categorySearch = ref('')
const filteredCategories = computed(() => {
    const query = categorySearch.value.trim().toLowerCase()
    return query ? props.categories.filter(category => category.title.toLowerCase().includes(query)) : props.categories
})

function selectAll() {
    selectedIds.value = props.categories.map(category => category.id)
}
</script>

<template>
    <div>
        <div class="flex items-center justify-between">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-200">Assign categories</label>
            <div class="flex items-center gap-2 text-xs">
                <button type="button" @click="selectAll" class="font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Select all</button>
                <span class="text-slate-300 dark:text-slate-600">|</span>
                <button type="button" @click="selectedIds = []" class="font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Deselect all</button>
            </div>
        </div>
        <p class="mt-0.5 text-xs text-slate-400">Users on this plan can access documents in the categories you select.</p>

        <div class="relative mt-2 mb-2">
            <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
            <input v-model="categorySearch" type="text" placeholder="Search categories"
                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-9 text-sm outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-white dark:focus:ring-white" />
            <button v-if="categorySearch" type="button" @click="categorySearch = ''" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                <X class="h-4 w-4" />
            </button>
        </div>

        <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2 dark:border-slate-700">
            <label v-for="category in filteredCategories" :key="category.id"
                class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 hover:bg-slate-50 dark:hover:bg-slate-800">
                <input type="checkbox" :value="category.id" v-model="selectedIds" class="sr-only" />
                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded border"
                    :class="selectedIds.includes(category.id) ? 'border-slate-900 bg-slate-900 dark:border-white dark:bg-white' : 'border-slate-300 dark:border-slate-600'">
                    <Check v-if="selectedIds.includes(category.id)" class="h-3 w-3 text-white dark:text-slate-900" />
                </span>
                <span class="text-sm text-slate-700 dark:text-slate-300">{{ category.title }}</span>
                <span v-if="category.parent_id" class="text-xs text-slate-400">— sub</span>
            </label>
            <p v-if="!filteredCategories.length" class="py-2 text-center text-xs italic text-slate-400">No categories match your search.</p>
        </div>
        <p v-if="selectedIds.length" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
            {{ selectedIds.length }} {{ selectedIds.length === 1 ? 'category' : 'categories' }} selected
        </p>
    </div>
</template>
