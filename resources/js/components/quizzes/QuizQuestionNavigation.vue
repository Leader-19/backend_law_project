<script setup lang="ts">
interface Question { id: number }

defineProps<{ questions: Question[]; currentIndex: number; answers: Record<number, number[]> }>()
const emit = defineEmits<{ navigate: [index: number] }>()
</script>

<template>
    <div class="flex flex-wrap gap-2 mb-6">
        <button v-for="(question, index) in questions" :key="question.id" @click="emit('navigate', index)"
            :class="[
                'w-8 h-8 rounded-full text-xs font-medium transition',
                index === currentIndex ? 'bg-blue-600 text-white' : answers[question.id]?.length > 0
                    ? 'bg-green-100 text-green-700 border border-green-300'
                    : 'bg-gray-100 text-gray-500 border border-gray-300 hover:bg-gray-200'
            ]">{{ index + 1 }}</button>
    </div>
</template>
