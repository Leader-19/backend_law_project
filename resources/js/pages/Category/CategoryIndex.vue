<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CategoryIndexTable from '@/components/category/CategoryIndexTable.vue'
import CategoryIndexFormDialogs from '@/components/category/CategoryIndexFormDialogs.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { Filter } from '@lucide/vue'
import { can } from '@/lib/can'
import { type BreadcrumbItem } from '@/types'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { computed, ref } from 'vue'

interface Category {
    id: number
    title: string
    description: string | null
    parent_id: number | null
    parent_title: string | null
    documents_count: number
    user_permissions: string[]
    access_type: 'public' | 'plan'
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'ប្រភេទ',
        href: '/categories',
    },
]

const props = defineProps<{
    categories: Category[]
    parents: { id: number; title: string }[]
    selectedParentIds: number[]
    pagination: Pagination
}>()

const isCreateOpen = ref(false)
const isEditOpen = ref(false)
const isDeleteOpen = ref(false)
const isBulkDeleteOpen = ref(false)
const editingId = ref<number | null>(null)
const deletingId = ref<number | null>(null)
const selectedIds = ref<number[]>([])
const selectedParentIds = ref<number[]>([...props.selectedParentIds])
const parentFilterSearch = ref('')
const isParentFilterOpen = ref(false)
const isAllSelected = computed(() => props.categories.length > 0 && props.categories.every((category) => selectedIds.value.includes(category.id)))

function hasPermission(category: Category, permission: string): boolean {
    return category.user_permissions.some(p => {
        const perms = p.split(',').map(s => s.trim())
        return perms.includes('manage') || perms.includes(permission)
    })
}

const canBulkDelete = computed(() => {
    if (selectedIds.value.length === 0) return false
    return selectedIds.value.every(id => {
        const category = props.categories.find(c => c.id === id)
        return category && hasPermission(category, 'delete')
    })
})
const filteredParents = computed(() => {
    const query = parentFilterSearch.value.trim().toLocaleLowerCase()
    return query ? props.parents.filter((parent) => parent.title.toLocaleLowerCase().includes(query)) : props.parents
})

const createForm = useForm({
    title: '',
    description: '',
    parent_id: null as number | null,
    access_type: 'plan' as 'public' | 'plan',
})

const editForm = useForm({
    title: '',
    description: '',
    parent_id: null as number | null,
    access_type: 'plan' as 'public' | 'plan',
})

function submitCreate() {
    createForm.post(route('categories.store'), {
        onSuccess: () => {
            isCreateOpen.value = false
            createForm.reset()
        }
    })
}

function openEditDialog(item: Category) {
    editingId.value = item.id
    editForm.clearErrors()
    editForm.title = item.title
    editForm.description = item.description ?? ''
    editForm.parent_id = item.parent_id
    editForm.access_type = item.access_type || 'plan'
    isEditOpen.value = true
}

function submitEdit() {
    if (editingId.value === null) return

    editForm.put(route('categories.update', editingId.value), {
        onSuccess: () => {
            isEditOpen.value = false
            editingId.value = null
            editForm.reset()
        }
    })
}

function deleteCategory(id: number) {
    deletingId.value = id
    isDeleteOpen.value = true
}

function toggleSelectAll() {
    selectedIds.value = isAllSelected.value ? [] : props.categories.map((category) => category.id)
}

function confirmDeleteCategory() {
    if (deletingId.value === null) return
    router.delete(route('categories.destroy', deletingId.value), {
        onSuccess: () => {
            isDeleteOpen.value = false
            deletingId.value = null
        }
    })
}

function deleteSelected() {
    if (selectedIds.value.length === 0) return
    isBulkDeleteOpen.value = true
}

function confirmDeleteSelected() {
    if (selectedIds.value.length === 0) return

    router.delete(route('categories.bulk-destroy'), {
        data: { ids: selectedIds.value },
        onSuccess: () => {
            selectedIds.value = []
            isBulkDeleteOpen.value = false
        }
    })
}

function handlePageChange(page: number) {
    router.get(route('categories.index'), {
        per_page: props.pagination.per_page,
        parent_ids: selectedParentIds.value,
        page: page
    }, { preserveState: true })
}

function handlePerPageChange(perPage: number) {
    router.get(route('categories.index'), {
        per_page: perPage,
        parent_ids: selectedParentIds.value,
        page: 1
    }, { preserveState: true })
}

function applyParentFilter() {
    router.get(route('categories.index'), {
        parent_ids: selectedParentIds.value,
        per_page: props.pagination.per_page,
        page: 1,
    }, { preserveState: true })
}

function clearParentFilter() {
    selectedParentIds.value = []
    applyParentFilter()
}
</script>

<template>
    <Head title="ប្រភេទ" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-3">

            <CategoryIndexFormDialogs
                v-model:create-open="isCreateOpen"
                v-model:edit-open="isEditOpen"
                v-model:create-form="createForm"
                v-model:edit-form="editForm"
                :parents="props.parents"
                :editing-id="editingId"
                :can-create="can('category.create')"
                @submit-create="submitCreate"
                @submit-edit="submitEdit"
            />
            <div class="relative mt-3 inline-block">
                <button type="button" class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50" @click="isParentFilterOpen = !isParentFilterOpen">
                    <Filter class="h-4 w-4" /> Filter by parent category
                    <span v-if="selectedParentIds.length" class="rounded-full bg-blue-100 px-1.5 py-0.5 text-xs text-blue-700">{{ selectedParentIds.length }}</span>
                </button>
                <div v-if="isParentFilterOpen" class="absolute left-0 z-40 mt-2 w-80 rounded-lg border border-gray-200 bg-white p-3 shadow-lg">
                    <input v-model="parentFilterSearch" type="search" placeholder="Search parent categories" class="mb-3 w-full rounded-md border border-gray-300 px-3 py-2 text-sm" />
                    <div class="max-h-64 overflow-y-auto">
                        <label v-for="parent in filteredParents" :key="parent.id" class="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-gray-50"><input v-model="selectedParentIds" type="checkbox" :value="parent.id" @change="applyParentFilter" /><span>{{ parent.title }}</span></label>
                        <p v-if="filteredParents.length === 0" class="px-2 py-3 text-sm text-gray-500">No categories found.</p>
                    </div>
                    <div class="mt-2 flex justify-between border-t border-gray-200 pt-2"><button type="button" class="text-sm text-blue-600 hover:underline" @click="clearParentFilter">Clear filter</button><button type="button" class="text-sm text-gray-600 hover:underline" @click="isParentFilterOpen = false">Close</button></div>
                </div>
            </div>

            <!-- Delete Confirmation -->
            <ConfirmModal
                :open="isDeleteOpen"
                title="Delete Category"
                description="Are you sure you want to delete this category? All documents inside will also be deleted. This action cannot be undone."
                confirm-label="Delete"
                @confirm="confirmDeleteCategory"
                @update:open="isDeleteOpen = $event"
            />

            <!-- Bulk Delete Confirmation -->
            <ConfirmModal
                :open="isBulkDeleteOpen"
                title="Delete Selected Categories"
                :description="`Are you sure you want to delete ${selectedIds.length} selected categories? All documents inside will also be deleted. This action cannot be undone.`"
                confirm-label="Delete All"
                @confirm="confirmDeleteSelected"
                @update:open="isBulkDeleteOpen = $event"
            />

            <CategoryIndexTable
                v-model:selected-ids="selectedIds"
                :categories="props.categories"
                :pagination="props.pagination"
                :is-all-selected="isAllSelected"
                :can-bulk-delete="canBulkDelete"
                :has-permission="hasPermission"
                @page-change="handlePageChange"
                @per-page-change="handlePerPageChange"
                @toggle-select-all="toggleSelectAll"
                @delete-selected="deleteSelected"
                @delete-category="deleteCategory"
                @edit="openEditDialog"
            />
        </div>
    </AppLayout>
</template>
