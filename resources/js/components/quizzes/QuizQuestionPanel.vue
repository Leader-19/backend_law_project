<script setup lang="ts">
import { CheckCircle } from '@lucide/vue'

interface QuizOption { id: number; option_text: string }
interface QuizQuestion { id: number; question: string; type: string; options: QuizOption[] }

defineProps<{ question: QuizQuestion }>()
const answers = defineModel<Record<number, number[]>>({ required: true })

function toggleOption(questionId: number, optionId: number) {
    const selected = answers.value[questionId] ?? []
    answers.value[questionId] = selected.includes(optionId)
        ? selected.filter(id => id !== optionId)
        : [...selected, optionId]
}
</script>

<template>
    <div class="bg-white border border-gray-200 rounded-lg p-6 mb-4">
        <h2 class="text-lg font-semibold text-gray-900 mb-1">{{ question.question }}</h2>
        <p class="text-xs text-gray-400 mb-1 capitalize">{{ question.type.replace('_', ' ') }}</p>
        <p class="text-xs text-blue-500 mb-4">Select all that apply</p>
        <div class="space-y-3">
            <button v-for="option in question.options" :key="option.id" @click="toggleOption(question.id, option.id)"
                :class="[
                    'w-full text-left p-4 rounded-lg border-2 transition',
                    answers[question.id]?.includes(option.id) ? 'border-blue-600 bg-blue-50 text-blue-900' : 'border-gray-200 hover:border-gray-300 text-gray-700'
                ]">
                <div class="flex items-center gap-3">
                    <div :class="[
                        'w-5 h-5 rounded border-2 flex items-center justify-center flex-shrink-0',
                        answers[question.id]?.includes(option.id) ? 'border-blue-600 bg-blue-600' : 'border-gray-300'
                    ]">
                        <CheckCircle v-if="answers[question.id]?.includes(option.id)" class="w-3 h-3 text-white" />
                    </div>
                    <span>{{ option.option_text }}</span>
                </div>
            </button>
        </div>
    </div>
</template>
