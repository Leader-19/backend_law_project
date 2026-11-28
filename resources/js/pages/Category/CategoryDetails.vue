<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import CategorySubcategoryList from '@/components/category/CategorySubcategoryList.vue';
import CategoryDocumentDialogs from '@/components/category/CategoryDocumentDialogs.vue';
import CategorySubcategoryDialog from '@/components/category/CategorySubcategoryDialog.vue';
import CategoryDocumentsTable from '@/components/category/CategoryDocumentsTable.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { Plus, FolderTree } from '@lucide/vue';
import ConfirmModal from '@/components/ConfirmModal.vue';
import { ref } from 'vue';

interface Category {
    id: number;
    title: string;
    description: string | null;
}

interface Subcategory {
    id: number;
    title: string;
    description: string | null;
    documents_count: number;
}

interface Document {
    id: number;
    doc_name: string;
    doc_title: string;
    description: string | null;
    doc_upload: string;
    image: string | null;
    category_id: number;
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'ប្រភេទ',
        href: '/categories',
    },
];

const props = defineProps<{
    category: Category;
    categories?: Category[];
    documents: Document[];
    subcategories?: Subcategory[];
    pagination: Pagination;
}>();

const isEditOpen = ref(false);
const isCreateDocumentOpen = ref(false);
const isDeleteDocumentOpen = ref(false);
const isSubcategoryOpen = ref(false);
const editingId = ref<number | null>(null);
const deletingDocumentId = ref<number | null>(null);

const createDocumentForm = useForm({
    doc_name: '',
    doc_title: '',
    description: '',
    doc_upload: null as File | null,
    image: null as File | null,
    category_id: props.category.id,
});

const editForm = useForm({
    doc_name: '',
    doc_title: '',
    description: '',
    doc_upload: null as File | null,
    image: null as File | null,
    category_id: '' as string | number,
});

const subcategoryForm = useForm({
    title: '',
    description: '',
    parent_id: null as number | null,
});

function submitCreateDocument() {
    createDocumentForm.post(route('documents.store'), {
        forceFormData: true,
        onSuccess: () => {
            isCreateDocumentOpen.value = false;
            createDocumentForm.reset();
            createDocumentForm.category_id = props.category.id;
        }
    });
}

function openEditDialog(item: Document) {
    editingId.value = item.id;
    editForm.clearErrors();
    editForm.doc_name = item.doc_name;
    editForm.doc_title = item.doc_title;
    editForm.description = item.description ?? '';
    editForm.category_id = item.category_id;
    editForm.doc_upload = null;
    editForm.image = null;
    isEditOpen.value = true;
}

function submitEdit() {
    if (editingId.value === null) return;

    editForm.post(route('documents.update', editingId.value), {
        forceFormData: true,
        onSuccess: () => {
            isEditOpen.value = false;
            editingId.value = null;
            editForm.reset();
        }
    });
}

function deleteDocument(id: number) {
    deletingDocumentId.value = id
    isDeleteDocumentOpen.value = true
}

function confirmDeleteDocument() {
    if (deletingDocumentId.value === null) return
    router.delete(route('documents.destroy', deletingDocumentId.value), {
        onSuccess: () => {
            isDeleteDocumentOpen.value = false
            deletingDocumentId.value = null
        }
    })
}

function openSubcategoryDialog() {
    subcategoryForm.reset();
    subcategoryForm.parent_id = props.category.id;
    isSubcategoryOpen.value = true;
}

function submitSubcategory() {
    subcategoryForm.post(route('categories.store'), {
        onSuccess: () => {
            isSubcategoryOpen.value = false;
            subcategoryForm.reset();
            router.reload({ only: ['subcategories'] });
        }
    });
}

function changePage(page: number) {
    router.get(route('categories.show', props.category.id), {
        page: page
    }, { preserveState: true });
}

function changeItemsPerPage(perPage: number) {
    router.get(route('categories.show', props.category.id), {
        per_page: perPage,
        page: 1
    }, { preserveState: true });
}
</script>

<template>
    <Head title="ព័ត៌មានប្រភេទ" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-8xl p-4 sm:p-6">
            <Link :href="route('categories.index')" class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300">
                ត្រឡប់ក្រោយ
            </Link>

            <div class="mb-6 mt-3 overflow-hidden rounded-[5px] border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="bg-gradient-to-r from-blue-700 to-indigo-700 p-6 text-white">
                    <div class="flex items-start gap-4"><div class="rounded-[5px] bg-white/15 p-3"><FolderTree class="h-6 w-6" /></div><div><p class="text-sm text-blue-100">ព័ត៌មានប្រភេទ</p><h1 class="text-2xl font-bold">{{ props.category.title }}</h1><p v-if="props.category.description" class="mt-2 text-sm text-blue-100">{{ props.category.description }}</p></div></div>
                </div>
            </div>

            <CategorySubcategoryList
                :subcategories="subcategories"
                @create="openSubcategoryDialog"
            />
            <h3 class="text-lg font-semibold mb-3">ឯកសារក្នុងប្រភេទ</h3>

            <div class="flex items-center justify-between mb-3">
                <div></div>
                <button
                    @click="isCreateDocumentOpen = true"
                    class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-white bg-green-600 rounded-md hover:bg-green-700 transition"
                >
                    <Plus class="w-4 h-4" />
                    បង្កើតឯកសារថ្មី
                </button>
            </div>

            <CategoryDocumentsTable
                :documents="documents"
                :pagination="pagination"
                @page-change="changePage"
                @per-page-change="changeItemsPerPage"
                @edit="openEditDialog"
                @delete="deleteDocument"
            />

            <div v-if="documents.length === 0" class="text-center py-8 text-gray-400">
                មិនមានឯកសារក្នុងប្រភេទនេះ
            </div>

            <CategoryDocumentDialogs
                v-model:edit-open="isEditOpen"
                v-model:create-open="isCreateDocumentOpen"
                v-model:edit-form="editForm"
                v-model:create-document-form="createDocumentForm"
                :categories="props.categories ?? []"
                :category-title="props.category.title"
                @submit-edit="submitEdit"
                @submit-create="submitCreateDocument"
            />
            <CategorySubcategoryDialog
                v-model:open="isSubcategoryOpen"
                v-model:form="subcategoryForm"
                @submit="submitSubcategory"
            />            <!-- Delete Document Confirmation -->
            <ConfirmModal
                :open="isDeleteDocumentOpen"
                title="Delete Document"
                description="Are you sure you want to delete this document? This action cannot be undone."
                confirm-label="Delete"
                @confirm="confirmDeleteDocument"
                @update:open="isDeleteDocumentOpen = $event"
            />
        </div>
    </AppLayout>
</template>
