<script setup lang="ts">
import type { Form } from '@inertiajs/vue3'
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
    DialogClose,
} from '@/components/ui/dialog'

interface CategoryOption {
    id: number
    title: string
    children?: CategoryOption[]
}

const props = defineProps<{ categories: CategoryOption[]; categoryTitle: string }>()
const createDocumentForm = defineModel<Form<any>>('createDocumentForm', { required: true })
const editForm = defineModel<Form<any>>('editForm', { required: true })
const isCreateDocumentOpen = defineModel<boolean>('createOpen', { required: true })
const isEditOpen = defineModel<boolean>('editOpen', { required: true })
const emit = defineEmits<{ 'submit-create': []; 'submit-edit': [] }>()

function handleCreateFileUpload(event: Event) {
    const input = event.target as HTMLInputElement
    if (input.files?.length) createDocumentForm.value.doc_upload = input.files[0]
}

function handleCreateImageUpload(event: Event) {
    const input = event.target as HTMLInputElement
    if (input.files?.length) createDocumentForm.value.image = input.files[0]
}

function handleEditFileUpload(event: Event) {
    const input = event.target as HTMLInputElement
    if (input.files?.length) editForm.value.doc_upload = input.files[0]
}

function handleEditImageUpload(event: Event) {
    const input = event.target as HTMLInputElement
    if (input.files?.length) editForm.value.image = input.files[0]
}
</script>
<template>
            <Dialog v-model:open="isEditOpen">
                <DialogContent class="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>កែសម្រួលឯកសារ</DialogTitle>
                        <DialogDescription>
                            កែសម្រួលពត៌មានឯកសារក្នុងប្រភេទនេះ
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="emit('submit-edit')" class="space-y-4 mt-4">
                        <div>
                            <label class="block text-sm font-medium">ឈ្មោះឯកសារ</label>
                            <input
                                type="text"
                                v-model="editForm.doc_name"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Enter document name"
                            />
                            <p v-if="editForm.errors.doc_name" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.doc_name }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">ចំណងជើង</label>
                            <input
                                type="text"
                                v-model="editForm.doc_title"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Enter title"
                            />
                            <p v-if="editForm.errors.doc_title" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.doc_title }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">ប្រភេទ</label>
                            <select
                                v-model="editForm.category_id"
                                class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2"
                            >
                                <option value="">Select Category</option>
                                <template v-for="cat in props.categories" :key="cat.id">
                                    <option :value="cat.id">
                                        {{ cat.title }}
                                    </option>
                                    <optgroup v-if="cat.children && cat.children.length" :label="cat.title + ' (subcategories)'">
                                        <option v-for="sub in cat.children" :key="sub.id" :value="sub.id">
                                            — {{ sub.title }}
                                        </option>
                                    </optgroup>
                                </template>
                            </select>
                            <p v-if="editForm.errors.category_id" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.category_id }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Upload File (leave empty to keep current)</label>
                            <input
                                type="file"
                                @change="handleEditFileUpload"
                                class="mt-1 block w-full text-sm border border-gray-300 rounded-md p-2"
                            />
                            <p v-if="editForm.errors.doc_upload" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.doc_upload }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Image (leave empty to keep current)</label>
                            <input
                                type="file"
                                @change="handleEditImageUpload"
                                accept="image/*"
                                class="mt-1 block w-full text-sm border border-gray-300 rounded-md p-2"
                            />
                            <p v-if="editForm.errors.image" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.image }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">រៀបរាប់</label>
                            <input
                                type="text"
                                v-model="editForm.description"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Optional description"
                            />
                            <p v-if="editForm.errors.description" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.description }}
                            </p>
                        </div>
                        <DialogFooter>
                            <DialogClose as-child>
                                <button
                                    type="button"
                                    class="px-3 py-2 text-xs font-medium text-gray-700 bg-gray-200 rounded hover:bg-gray-300"
                                >
                                    បោះបង់
                                </button>
                            </DialogClose>
                            <button
                                type="submit"
                                :disabled="editForm.processing"
                                class="px-3 py-2 text-xs font-medium text-white bg-blue-600 rounded hover:bg-blue-700 disabled:opacity-50"
                            >
                                រក្សាទុក
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog v-model:open="isCreateDocumentOpen">
                <DialogContent class="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>បង្កើតឯកសារថ្មី</DialogTitle>
                        <DialogDescription>
                            បញ្ចូលពត៌មានឯកសារថ្មីក្នុងប្រភេទនេះ
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="emit('submit-create')" class="space-y-4 mt-4">
                        <div>
                            <label class="block text-sm font-medium">ឈ្មោះឯកសារ</label>
                            <input
                                type="text"
                                v-model="createDocumentForm.doc_name"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="ដាក់ឈ្មោះឯកសារ"
                            />
                            <p v-if="createDocumentForm.errors.doc_name" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.doc_name }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">ចំណងជើង</label>
                            <input
                                type="text"
                                v-model="createDocumentForm.doc_title"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="ចំណងជើង"
                            />
                            <p v-if="createDocumentForm.errors.doc_title" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.doc_title }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">ប្រភេទ</label>
                            <input
                                type="text"
                                :value="categoryTitle"
                                disabled
                                class="mt-1 block w-full rounded-md border border-gray-200 bg-gray-100 px-3 py-2 text-gray-600"
                            />
                            <p v-if="createDocumentForm.errors.category_id" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.category_id }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Upload File</label>
                            <input
                                type="file"
                                @change="handleCreateFileUpload"
                                class="mt-1 block w-full text-sm border border-gray-300 rounded-md p-2"
                            />
                            <p v-if="createDocumentForm.errors.doc_upload" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.doc_upload }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Image</label>
                            <input
                                type="file"
                                @change="handleCreateImageUpload"
                                accept="image/*"
                                class="mt-1 block w-full text-sm border border-gray-300 rounded-md p-2"
                            />
                            <p v-if="createDocumentForm.errors.image" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.image }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">រៀបរាប់</label>
                            <input
                                type="text"
                                v-model="createDocumentForm.description"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Optional description"
                            />
                            <p v-if="createDocumentForm.errors.description" class="text-red-500 text-sm mt-1">
                                {{ createDocumentForm.errors.description }}
                            </p>
                        </div>
                        <DialogFooter>
                            <DialogClose as-child>
                                <button
                                    type="button"
                                    class="px-3 py-2 text-xs font-medium text-gray-700 bg-gray-200 rounded hover:bg-gray-300"
                                >
                                    បោះបង់
                                </button>
                            </DialogClose>
                            <button
                                type="submit"
                                :disabled="createDocumentForm.processing"
                                class="px-3 py-2 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-50"
                            >
                                បង្កើត
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
</template>
