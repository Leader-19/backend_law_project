<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Plus } from '@lucide/vue'
import { route } from 'ziggy-js'

interface Subcategory {
    id: number
    title: string
    description: string | null
    documents_count: number
}

defineProps<{ subcategories?: Subcategory[] }>()
const emit = defineEmits<{ create: [] }>()
</script>
<template>
            <div class="mb-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold">ប្រភេទរង</h3>
                    <button
                        @click="emit('create')"
                        class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-md hover:bg-blue-700 transition"
                    >
                        <Plus class="w-4 h-4" />
                        បង្កើតប្រភេទរង
                    </button>
                </div>
                <div v-if="subcategories && subcategories.length > 0" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="sub in subcategories" :key="sub.id"
                        class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-medium text-gray-900 dark:text-gray-100">{{ sub.title }}</h4>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1" v-if="sub.description">
                                    {{ sub.description }}
                                </p>
                            </div>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                {{ sub.documents_count }} ឯកសារ
                            </span>
                        </div>
                        <Link :href="route('categories.show', sub.id)"
                            class="mt-3 inline-block text-xs text-blue-600 hover:underline">
                            មើលឯកសារ
                        </Link>
                    </div>
                </div>
            </div>
</template>
