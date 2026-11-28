<script setup lang="ts">
import type { Form } from '@inertiajs/vue3'
import CategoryPicker from '@/components/CategoryPicker.vue'
import { Plus } from '@lucide/vue'
import {
    Dialog,
    DialogTrigger,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
    DialogClose,
} from '@/components/ui/dialog'

interface ParentCategory {
    id: number
    title: string
}

const props = defineProps<{
    parents: ParentCategory[]
    editingId: number | null
    canCreate: boolean
}>()
const createForm = defineModel<Form<any>>('createForm', { required: true })
const editForm = defineModel<Form<any>>('editForm', { required: true })
const isCreateOpen = defineModel<boolean>('createOpen', { required: true })
const isEditOpen = defineModel<boolean>('editOpen', { required: true })
const emit = defineEmits<{ 'submit-create': []; 'submit-edit': [] }>()
</script>
<template>
            <Dialog v-model:open="isCreateOpen">
                <DialogTrigger as-child>
                    <button
                        v-if="props.canCreate"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-blue-600 rounded-md hover:bg-blue-700 transition"
                    >
                        <Plus class="w-4 h-4" />
                        បង្កើត​ ប្រភេទថ្មី
                    </button>
                </DialogTrigger>
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>បង្កើត​ ប្រភេទថ្មី</DialogTitle>
                        <DialogDescription>
                            បញ្ចូលពត៌មានប្រភេទថ្មី
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="emit('submit-create')" class="space-y-4 mt-4">
                        <div>
                            <label class="block text-sm font-medium">ឈ្មោះប្រភេទ</label>
                            <input
                                type="text"
                                v-model="createForm.title"
                                class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2"
                                placeholder="ដាក់ឈ្មោះប្រភេទ"
                            />
                            <p v-if="createForm.errors.title" class="text-red-500 text-sm mt-1">
                                {{ createForm.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">រៀបរាប់</label>
                            <input
                                type="text"
                                v-model="createForm.description"
                                class="mt-1 block w-full border rounded-md border-gray-300 px-3 py-2"
                                placeholder="រៀបរាប់"
                            />
                            <p v-if="createForm.errors.description" class="text-red-500 text-sm mt-1">
                                {{ createForm.errors.description }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">ប្រភេទមេ</label>
                            <CategoryPicker
                                v-model="createForm.parent_id"
                                :categories="props.parents"
                                input-id="quick-create-category-parent"
                            />
                            <p class="mt-1 text-xs text-gray-500">ស្វែងរកប្រភេទមេ ឬទុកទទេដើម្បីបង្កើតប្រភេទមេថ្មី</p>
                            <p v-if="createForm.errors.parent_id" class="text-red-500 text-sm mt-1">
                                {{ createForm.errors.parent_id }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Access</label>
                            <select v-model="createForm.access_type" class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2">
                                <option value="public">Public — all registered users</option>
                                <option value="plan">Plan — users with an assigned active plan</option>
                            </select>
                            <p v-if="createForm.errors.access_type" class="text-red-500 text-sm mt-1">{{ createForm.errors.access_type }}</p>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <button
                                    type="button"
                                    class="px-3 py-2 text-xs font-medium border text-gray-700 bg-gray-200 rounded hover:bg-gray-300"
                                >
                                    បោះបង់
                                </button>
                            </DialogClose>
                            <button
                                type="submit"
                                :disabled="createForm.processing"
                                class="px-3 py-2 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-50"
                            >
                                បង្កើត
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog v-model:open="isEditOpen">
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>កែរ ប្រភេទ</DialogTitle>
                        <DialogDescription>
                            កែសម្រួលពត៌មានប្រភេទ
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="emit('submit-edit')" class="space-y-4 mt-4">
                        <div>
                            <label class="block text-sm font-medium">ឈ្មោះ</label>
                            <input
                                type="text"
                                v-model="editForm.title"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Enter the name"
                            />
                            <p v-if="editForm.errors.title" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">រៀបរាប់</label>
                            <input
                                type="text"
                                v-model="editForm.description"
                                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2"
                                placeholder="Enter description"
                            />
                            <p v-if="editForm.errors.description" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.description }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">ប្រភេទមេ</label>
                            <CategoryPicker
                                v-model="editForm.parent_id"
                                :categories="props.parents.filter((parent) => parent.id !== props.editingId)"
                                input-id="quick-update-category-parent"
                            />
                            <p class="mt-1 text-xs text-gray-500">ស្វែងរកប្រភេទមេ ឬលុបអក្សរដើម្បីដកប្រភេទមេ</p>
                            <p v-if="editForm.errors.parent_id" class="text-red-500 text-sm mt-1">
                                {{ editForm.errors.parent_id }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Access</label>
                            <select v-model="editForm.access_type" class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2">
                                <option value="public">Public — all registered users</option>
                                <option value="plan">Plan — users with an assigned active plan</option>
                            </select>
                            <p v-if="editForm.errors.access_type" class="text-red-500 text-sm mt-1">{{ editForm.errors.access_type }}</p>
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
                                កែរ ប្រភេទ
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
</template>
