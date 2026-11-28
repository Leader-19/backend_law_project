<script setup lang="ts">
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { Link } from '@inertiajs/vue3'
import { Eye, Pencil, ShieldCheck, Trash2 } from '@lucide/vue'
import { route } from 'ziggy-js'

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

const props = defineProps<{
    categories: Category[]
    pagination: Pagination
    isAllSelected: boolean
    canBulkDelete: boolean
    hasPermission: (category: Category, permission: string) => boolean
}>()
const selectedIds = defineModel<number[]>('selectedIds', { required: true })
const emit = defineEmits<{
    'page-change': [page: number]
    'per-page-change': [perPage: number]
    'toggle-select-all': []
    'delete-selected': []
    'delete-category': [id: number]
    edit: [category: Category]
}>()
</script>
<template>
            <DataTable
                :data="props.categories"
                :pagination="props.pagination"
                :columns="['select', 'stt', 'title', 'access_type', 'parent_title', 'description', 'documents_count', 'actions']"
                class="mt-3"
                @page-change="emit('page-change', $event)"
                @per-page-change="emit('per-page-change', $event)"
            >
                <template #header-select>
                    <input type="checkbox" :checked="isAllSelected" @change="emit('toggle-select-all')" aria-label="Select all categories" />
                </template>
                <template #select="{ item }">
                    <input v-model="selectedIds" type="checkbox" :value="item.id" :aria-label="`Select ${item.title}`" />
                </template>
                <template #header-stt>លរ</template>
                <template #header-title>ឈ្មោះ</template>
                <template #header-parent_title>ប្រភេទមេ</template>
                <template #header-access_type>Access</template>
                <template #header-description>ការរៀបរាប់</template>
                <template #header-documents_count>ឯកសារ</template>
                <template #header-actions>សកម្មភាព</template>

                <template #stt="{ index }">
                    {{ (props.pagination.current_page - 1) * props.pagination.per_page + index + 1 }}
                </template>

                <template #title="{ item }">
                    <span v-if="item.parent_id" class="ml-4 text-gray-500">— {{ item.title }}</span>
                    <span v-else>{{ item.title }}</span>
                </template>

                <template #parent_title="{ item }">
                    {{ item.parent_title || '-' }}
                </template>

                <template #access_type="{ item }">
                    <span class="rounded-full px-2 py-1 text-xs font-medium" :class="item.access_type === 'public' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'">
                        {{ item.access_type === 'public' ? 'Public' : 'Plan' }}
                    </span>
                </template>

                <template #description="{ item }">
                    {{ item.description }}
                </template>

                <template #documents_count="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        {{ item.documents_count }} ឯកសារ
                    </span>
                </template>

                <template #actions="{ item }">
                    <div class="flex gap-2">
                        <Link :href="route('categories.show', item.id)"
                            class="cursor-pointer p-2 font-medium text-white bg-gray-700 rounded">
                            <Eye class="w-4 h-4" />
                        </Link>

                        <Link v-if="hasPermission(item, 'edit')" :href="route('categories.permissions.index', item.id)"
                            class="cursor-pointer p-2 font-medium text-white bg-violet-600 rounded" title="Manage access">
                            <ShieldCheck class="w-4 h-4" />
                        </Link>

                        <button
                            v-if="hasPermission(item, 'edit')"
                            @click="emit('edit', item)"
                            class="cursor-pointer p-2 font-medium text-white bg-blue-500 rounded"
                        >
                            <Pencil class="w-4 h-4" />
                        </button>

                        <button v-if="hasPermission(item, 'delete')" @click="emit('delete-category', item.id)"
                            class="cursor-pointer p-2 font-medium text-white bg-red-500 rounded">
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                </template>
            </DataTable>

            <div v-if="selectedIds.length && canBulkDelete" class="mt-3 flex items-center gap-3">
                <span class="text-sm text-gray-600">{{ selectedIds.length }} selected</span>
                <button @click="emit('delete-selected')" class="inline-flex items-center gap-2 rounded bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">
                    <Trash2 class="w-4 h-4" /> Delete selected
                </button>
            </div>
</template>
