<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import FrontendCategoryAssignmentPicker from '@/components/users/FrontendCategoryAssignmentPicker.vue'
import { type BreadcrumbItem } from '@/types'
import { Head, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
// import { FolderTree, Search, X, Check, Trash2, ChevronLeft, ChevronRight } from '@lucide/vue'

interface User {
    id: number
    name: string
    email: string
}

interface Category {
    id: number
    title: string
    description: string
    permission: string
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Frontend Users', href: '/frontend-users' },
    { title: 'Category Assignment', href: '#' },
]

const props = defineProps<{
    user: User
    assignedCategories: Category[]
    allCategories: Category[]
    availablePermissions: string[]
    pagination: Pagination
}>()

function initials(name: string) {
    const parts = name.trim().split(/\s+/).filter(Boolean)
    if (parts.length === 0) return '?'
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
}

const selected = ref<Record<number, string[]>>({})

const selectedCount = computed(() => Object.keys(selected.value).length)

function saveAssignments() {
    const assignments: Array<{ category_id: number; permissions: string[] }> = []
    for (const [categoryId, perms] of Object.entries(selected.value)) {
        if (perms.length > 0) {
            assignments.push({
                category_id: Number(categoryId),
                permissions: perms,
            })
        }
    }

    if (assignments.length === 0) return

    router.post(`/frontend-users/${props.user.id}/categories`, { assignments }, {
        onSuccess: () => { selected.value = {} },
    })
}

function removeAssignment(categoryId: number) {
    router.delete(`/frontend-users/${props.user.id}/categories/${categoryId}`, {
        preserveScroll: true,
    })
}

function clearSelection() {
    selected.value = {}
}
</script>

<template>
    <Head title="Category Assignment" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- categories page model -->
        <main class="mx-auto w-full max-w-none space-y-8 p-4 pb-28 sm:p-6 lg:p-8">
            <!-- Header -->
            <header class="flex items-center gap-4 border-b border-slate-200 pb-6 dark:border-slate-800">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-slate-900 text-lg font-semibold text-white dark:bg-white dark:text-slate-900">
                    {{ initials(user.name) }}
                </div>
                <div>
                    <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Category access</h1>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                        {{ user.name }} · {{ user.email }}
                    </p>
                </div>
            </header>

            <FrontendCategoryAssignmentPicker
                v-model:selected="selected"
                :user="props.user"
                :assigned-categories="props.assignedCategories"
                :all-categories="props.allCategories"
                :available-permissions="props.availablePermissions"
                @remove-assignment="removeAssignment"
            />
        </main>

        <!-- Sticky action bar -->
        <div class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
            <div class="mx-auto flex max-w-none items-center justify-end gap-3 p-4 lg:px-8">
                <button
                    v-if="selectedCount > 0"
                    type="button"
                    @click="clearSelection"
                    class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Clear ({{ selectedCount }})
                </button>
                <button
                    type="button"
                    :disabled="selectedCount === 0"
                    @click="saveAssignments"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                >
                    Save assignments
                    <span v-if="selectedCount > 0" class="rounded-full bg-white/20 px-2 py-0.5 text-xs dark:bg-slate-900/10">{{ selectedCount }}</span>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
