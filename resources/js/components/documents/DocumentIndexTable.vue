<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { FileText, Pencil, Trash2 } from '@lucide/vue'
import { route } from 'ziggy-js'

interface Document {
    id: number
    doc_name: string
    doc_title: string
    description: string | null
    doc_upload: string
    image: string | null
    category_id: number
}

interface Pagination {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const props = defineProps<{ documents: Document[]; pagination: Pagination; isAllSelected: boolean }>()
const selectedIds = defineModel<number[]>('selectedIds', { required: true })
const emit = defineEmits<{
    'page-change': [page: number]
    'per-page-change': [perPage: number]
    'toggle-select-all': []
    edit: [document: Document]
    delete: [id: number]
}>()
</script>
<template>
            <DataTable
                :data="props.documents"
                :pagination="props.pagination"
                :columns="['select', 'stt', 'doc_name', 'doc_title', 'image', 'doc_upload', 'description', 'actions']"
                class="mt-3"
                @page-change="emit('page-change', $event)"
                @per-page-change="emit('per-page-change', $event)"
            >
                <template #header-select>
                    <input type="checkbox" :checked="isAllSelected" @change="emit('toggle-select-all')" aria-label="Select all documents" />
                </template>
                <template #select="{ item }">
                    <input v-model="selectedIds" type="checkbox" :value="item.id" :aria-label="`Select ${item.doc_name}`" />
                </template>
                <template #header-stt>លរ</template>
                <template #header-doc_name>ឈ្មោះ​ ឯកសារ</template>
                <template #header-doc_title>ចំណងជើង</template>
                <template #header-image>រូបភាព</template>
                <template #header-doc_upload>File</template>
                <template #header-description>រៀបរាប់</template>
                <template #header-actions>សកម្មភាព</template>

                <template #stt="{ index }">
                    {{ (props.pagination.current_page - 1) * props.pagination.per_page + index + 1 }}
                </template>

                <template #image="{ item }">
                    <div v-if="item.image" class="w-16 h-16 overflow-hidden rounded border border-gray-200">
                        <a
                            :href="`/storage/${item.image}`"
                            target="_blank"
                            class="block w-full h-full"
                        >
                            <img
                                :src="`/storage/${item.image}`"
                                :alt="item.doc_name"
                                class="w-full h-full object-cover hover:scale-105 transition-transform"
                            />
                        </a>
                    </div>
                    <span v-else class="text-gray-400 text-xs">-</span>
                </template>

                <template #doc_upload="{ item }">
                    <a
                        :href="`/storage/${item.doc_upload}`"
                        target="_blank"
                        class="text-blue-600 hover:underline"
                    >
                        View
                    </a>
                </template>

                <template #actions="{ item }">
                    <div class="flex justify-center gap-2">

                        <Link
                            :href="route('documents.show', item.id)"
                            class="p-2 bg-gray-800 rounded hover:bg-gray-700"
                        >
                            <FileText class="w-4 h-4 text-white" />
                        </Link>

                        <button
                            @click="emit('edit', item)"
                            class="p-2 bg-blue-500 rounded hover:bg-blue-900"
                        >
                            <Pencil class="w-4 h-4 text-white" />
                        </button>

                        <button
                            @click="emit('delete', item.id)"
                            class="p-2 bg-red-500 rounded hover:bg-red-700"
                        >
                            <Trash2 class="w-4 h-4 text-white" />
                        </button>

                    </div>
                </template>
            </DataTable>
</template>
