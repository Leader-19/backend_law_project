<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { AlertCircle, ArrowUpRight, Check, ChevronDown, Filter, FolderTree, Search, X } from '@lucide/vue'

interface Category {
    id: number
    title: string
    description: string | null
    documents_count: number
    permission?: string
    parent_id?: number | null
}

const props = defineProps<{ categories: Category[]; isAdmin: boolean }>()
const categories = computed(() => props.categories)
const isAdmin = computed(() => props.isAdmin)
// Category search + sort
const categorySearch = ref('');
const categorySort = ref<'title_asc' | 'title_desc' | 'docs_desc' | 'docs_asc'>('title_asc');

// Excel-style "filter by name" dropdown. A category id in this set is
// hidden from the list; empty set (the default) means nothing is hidden.
const hiddenCategoryIds = ref<Set<number>>(new Set());
const categoryFilterOpen = ref(false);
const categoryFilterListSearch = ref('');
const categoryFilterRef = ref<HTMLElement | null>(null);

// The full, alphabetical list of names shown inside the filter dropdown,
// independent of the main search/sort applied to the grid itself.
const categoryFilterOptions = computed(() => {
    const list = [...(props.categories)].sort((a, b) => a.title.localeCompare(b.title));
    const q = categoryFilterListSearch.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((cat) => cat.title.toLowerCase().includes(q));
});

const isCategoryFilterActive = computed(() => hiddenCategoryIds.value.size > 0);

function isCategoryChecked(id: number) {
    return !hiddenCategoryIds.value.has(id);
}

function toggleCategoryChecked(id: number) {
    const next = new Set(hiddenCategoryIds.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    hiddenCategoryIds.value = next;
}

function selectAllCategoryFilters() {
    hiddenCategoryIds.value = new Set();
}

function clearAllCategoryFilters() {
    hiddenCategoryIds.value = new Set((props.categories).map((c) => c.id));
}

function toggleCategoryFilterOpen() {
    categoryFilterOpen.value = !categoryFilterOpen.value;
}

function handleClickOutsideFilter(event: MouseEvent) {
    if (categoryFilterRef.value && !categoryFilterRef.value.contains(event.target as Node)) {
        categoryFilterOpen.value = false;
    }
}

onMounted(() => document.addEventListener('click', handleClickOutsideFilter));
onUnmounted(() => document.removeEventListener('click', handleClickOutsideFilter));

const sortedCategories = computed(() => {
    let list = [...(props.categories)].filter((cat) => !hiddenCategoryIds.value.has(cat.id));

    const q = categorySearch.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (cat) =>
                cat.title.toLowerCase().includes(q) ||
                (cat.description && cat.description.toLowerCase().includes(q))
        );
    }

    switch (categorySort.value) {
        case 'title_desc':
            return list.sort((a, b) => b.title.localeCompare(a.title));
        case 'docs_desc':
            return list.sort((a, b) => (b.documents_count ?? 0) - (a.documents_count ?? 0));
        case 'docs_asc':
            return list.sort((a, b) => (a.documents_count ?? 0) - (b.documents_count ?? 0));
        case 'title_asc':
        default:
            return list.sort((a, b) => a.title.localeCompare(b.title));
    }
});

const permissionBadgeClass: Record<string, string> = {
    manage: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    edit: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
    create: 'bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-300',
    view: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
    delete: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
};
</script>
<template>
            <div v-if="categories.length"
                class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div
                    class="mb-4 flex flex-col gap-3 border-b border-slate-100 pb-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2">
                        <FolderTree class="h-5 w-5 text-slate-400" />
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                            {{ isAdmin ? 'All categories' : 'My assigned categories' }}
                        </h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            ({{ sortedCategories.length }}{{ categorySearch ? ` of ${categories.length}` : '' }})
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input v-model="categorySearch" type="text" placeholder="Search categories"
                                class="w-40 rounded-lg border border-slate-200 bg-white py-1.5 pl-8 pr-8 text-xs outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-white dark:focus:ring-white sm:w-52" />
                            <button v-if="categorySearch" @click="categorySearch = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </div>

                        <select v-model="categorySort"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <option value="title_asc">Name A–Z</option>
                            <option value="title_desc">Name Z–A</option>
                            <option value="docs_desc">Most items</option>
                            <option value="docs_asc">Fewest items</option>
                        </select>

                        <!-- Excel-style checkbox filter by category name -->
                        <div ref="categoryFilterRef" class="relative">
                            <button type="button" @click="toggleCategoryFilterOpen"
                                class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors"
                                :class="isCategoryFilterActive
                                    ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'">
                                <Filter class="h-3.5 w-3.5" />
                                Filter
                                <span v-if="isCategoryFilterActive" class="rounded-full px-1.5 text-[10px] font-bold"
                                    :class="isCategoryFilterActive ? 'bg-white/20' : ''">
                                    {{ categoryFilterOptions.length - hiddenCategoryIds.size }}
                                </span>
                                <ChevronDown class="h-3.5 w-3.5" />
                            </button>

                            <div v-if="categoryFilterOpen"
                                class="absolute right-0 z-20 mt-2 w-64 rounded-lg border border-slate-200 bg-white p-2 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                <div class="relative mb-2">
                                    <Search
                                        class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                    <input v-model="categoryFilterListSearch" type="text" placeholder="Search names"
                                        class="w-full rounded-md border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-2 text-xs outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                                </div>

                                <div class="mb-1 flex items-center justify-between px-1">
                                    <button type="button" @click="selectAllCategoryFilters"
                                        class="text-[11px] font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                                        Select all
                                    </button>
                                    <button type="button" @click="clearAllCategoryFilters"
                                        class="text-[11px] font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                                        Clear all
                                    </button>
                                </div>

                                <div
                                    class="max-h-56 overflow-y-auto border-t border-slate-100 pt-1 dark:border-slate-800">
                                    <label v-for="cat in categoryFilterOptions" :key="cat.id"
                                        class="flex cursor-pointer items-center gap-2 rounded-md px-1.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded border"
                                            :class="isCategoryChecked(cat.id)
                                                ? 'border-slate-900 bg-slate-900 dark:border-white dark:bg-white'
                                                : 'border-slate-300 dark:border-slate-600'">
                                            <Check v-if="isCategoryChecked(cat.id)"
                                                class="h-3 w-3 text-white dark:text-slate-900" />
                                        </span>
                                        <input type="checkbox" :checked="isCategoryChecked(cat.id)"
                                            @change="toggleCategoryChecked(cat.id)" class="sr-only" />
                                        <span class="truncate">{{ cat.title }}</span>
                                    </label>
                                    <p v-if="!categoryFilterOptions.length"
                                        class="px-1.5 py-3 text-center text-xs text-slate-400">
                                        No matching names.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <Link href="/categories"
                            class="flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                            {{ isAdmin ? 'Manage all' : 'View all' }}
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                <div v-if="sortedCategories.length === 0" class="py-12 text-center">
                    <AlertCircle class="mx-auto mb-2 h-8 w-8 text-slate-300 dark:text-slate-600" />
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ isCategoryFilterActive && !categorySearch
                            ? 'No categories are checked in the filter.'
                            : `No categories found matching "${categorySearch}"` }}
                    </p>
                    <button v-if="categorySearch" @click="categorySearch = ''"
                        class="mt-3 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                        Clear search
                    </button>
                    <button v-else-if="isCategoryFilterActive" @click="selectAllCategoryFilters"
                        class="mt-3 text-xs font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                        Reset filter
                    </button>
                </div>

                <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="category in sortedCategories" :key="category.id"
                        :href="`/categories/${category.id}/dashboard`"
                        class="group flex items-center gap-3 rounded-xl border border-slate-200 p-4 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:hover:border-slate-700 dark:hover:bg-slate-800/60">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <FolderTree class="h-5 w-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ category.title
                                }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                <template v-if="isAdmin">
                                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{
                                        category.documents_count }}</span> items
                                    <span v-if="category.parent_id" class="ml-1 text-slate-400">· sub-category</span>
                                </template>
                                <template v-else>
                                    {{ category.documents_count }} documents ·
                                    <span
                                        class="ml-1 inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                        :class="permissionBadgeClass[category.permission || 'view'] || permissionBadgeClass.view">
                                        {{ category.permission || 'view' }}
                                    </span>
                                </template>
                            </p>
                            <p v-if="isAdmin && category.description" class="mt-0.5 truncate text-xs text-slate-400">{{
                                category.description }}</p>
                        </div>
                        <ArrowUpRight
                            class="h-4 w-4 shrink-0 text-slate-300 transition-colors group-hover:text-slate-500 dark:group-hover:text-slate-300" />
                    </Link>
                </div>
            </div>
</template>
