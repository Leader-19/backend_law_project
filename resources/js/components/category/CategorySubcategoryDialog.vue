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

const open = defineModel<boolean>('open', { required: true })
const form = defineModel<Form<any>>('form', { required: true })
const emit = defineEmits<{ submit: [] }>()
</script>
<template>
            <Dialog v-model:open="open">
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>បង្កើតប្រភេទរង</DialogTitle>
                        <DialogDescription>
                            បង្កើតប្រភេទរងក្រោយប្រភេទមេ
                        </DialogDescription>
                    </DialogHeader>
                    <form @submit.prevent="emit('submit')" class="space-y-4 mt-4">
                        <div>
                            <label class="block text-sm font-medium">ឈ្មោះប្រភេទរង</label>
                            <input
                                type="text"
                                v-model="form.title"
                                class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2"
                                placeholder="ដាក់ឈ្មោះប្រភេទរង"
                            />
                            <p v-if="form.errors.title" class="text-red-500 text-sm mt-1">
                                {{ form.errors.title }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">រៀបរាប់</label>
                            <input
                                type="text"
                                v-model="form.description"
                                class="mt-1 block w-full rounded-md border-gray-300 px-3 py-2"
                                placeholder="រៀបរាប់"
                            />
                            <p v-if="form.errors.description" class="text-red-500 text-sm mt-1">
                                {{ form.errors.description }}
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
                                :disabled="form.processing"
                                class="px-3 py-2 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-50"
                            >
                                បង្កើត
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
</template>
