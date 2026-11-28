<script setup lang="ts">
import { Plus, X } from '@lucide/vue'

const props = defineProps<{ modelValue: string[] }>()
const emit = defineEmits<{ 'update:modelValue': [features: string[]] }>()
const featureInput = defineModel<string>('featureInput', { default: '' })

function addFeature() {
    const feature = featureInput.value.trim()
    if (!feature || props.modelValue.includes(feature)) return
    emit('update:modelValue', [...props.modelValue, feature])
    featureInput.value = ''
}

function removeFeature(index: number) {
    emit('update:modelValue', props.modelValue.filter((_, itemIndex) => itemIndex !== index))
}
</script>

<template>
    <div>
        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">Plan features</label>
        <div class="mt-1.5 flex gap-2">
            <input v-model="featureInput" type="text" placeholder="Add a feature, e.g. Priority support" @keydown.enter.prevent="addFeature"
                class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-slate-900 focus:ring-1 focus:ring-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:border-white dark:focus:ring-white" />
            <button type="button" @click="addFeature"
                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                <Plus class="h-3.5 w-3.5" /> Add
            </button>
        </div>
        <div v-if="modelValue.length" class="mt-2 flex flex-wrap gap-1.5">
            <span v-for="(feature, index) in modelValue" :key="index"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 py-1 pl-2.5 pr-1.5 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                {{ feature }}
                <button type="button" @click="removeFeature(index)" class="text-slate-400 hover:text-red-500">
                    <X class="h-3 w-3" />
                </button>
            </span>
        </div>
    </div>
</template>
