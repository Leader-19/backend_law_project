<script setup lang="ts">
interface Category { id: number; title: string }

defineProps<{ categories: Category[]; hasActiveFilters: boolean }>()
const search = defineModel<string>('search', { required: true })
const category = defineModel<string | number>('category', { required: true })
const dateFrom = defineModel<string>('dateFrom', { required: true })
const dateTo = defineModel<string>('dateTo', { required: true })
const emit = defineEmits<{ clear: [] }>()
</script>

<template>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">ស្វែងរក</label>
                <input v-model="search" type="text" placeholder="ស្វែងរកតាមចំណងជើង ឬ អត្ថបទ..."
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">ប្រភេទ</label>
                <select v-model="category" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">ទាំងអស់</option>
                    <option v-for="item in categories" :key="item.id" :value="item.id">{{ item.title }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">ពីថ្ងៃ</label>
                <input v-model="dateFrom" type="date" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">ដល់ថ្ងៃ</label>
                <input v-model="dateTo" type="date" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
            </div>
        </div>
        <div v-if="hasActiveFilters" class="mt-3 flex justify-end">
            <button @click="emit('clear')" class="text-sm text-red-600 hover:text-red-700 font-medium">សម្អាតតម្រងទាំងអស់</button>
        </div>
    </div>
</template>
