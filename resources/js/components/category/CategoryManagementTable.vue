<script setup lang="ts">
import DataTable from '@/components/ui/data-table/DataTable.vue'
import { Pencil, Trash2 } from '@lucide/vue'

interface Category {
    id: number
    title: string
}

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

const props = defineProps<{ documents: Document[]; categories: Category[]; pagination: Pagination }>()
const emit = defineEmits<{
    'page-change': [page: number]
    'per-page-change': [perPage: number]
    edit: [document: Document]
    delete: [id: number]
}>()
</script>
<template>
            <DataTable
                :data="props.documents"
                :pagination="props.pagination"
                :columns="['stt', 'doc_name', 'doc_title', 'category', 'image', 'doc_upload', 'description', 'actions']"
                @page-change="emit('page-change', $event)"
                @per-page-change="emit('per-page-change', $event)"
            >
                <template #header-stt>លរ</template>
                <template #header-doc_name>ឈ្មោះ​ ឯកសារ</template>
                <template #header-doc_title>ចំណងជើង</template>
                <template #header-category>ប្រភេទ</template>
                <template #header-image>រូបភាព</template>
                <template #header-doc_upload>File</template>
                <template #header-description>រៀបរាប់</template>
                <template #header-actions>សកម្មភាព</template>

                <template #stt="{ index }">
                    {{ (pagination.current_page - 1) * pagination.per_page + index + 1 }}
                </template>

                <template #doc_name="{ item }">
                    {{ item.doc_name }}
                </template>

                <template #doc_title="{ item }">
                    {{ item.doc_title }}
                </template>

                <template #category="{ item }">
                    {{ props.categories.find(c => c.id === item.category_id)?.title ?? '-' }}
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

                <template #description="{ item }">
                    {{ item.description ?? '-' }}
                </template>

                <template #actions="{ item }">
                    <div class="flex justify-center gap-2">
                        <button
                            @click="emit('edit', item)"
                            class="p-2 bg-blue-500 rounded hover:bg-blue-700"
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
