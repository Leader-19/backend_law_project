<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ArrowLeft, Plus } from '@lucide/vue'
import { ref } from 'vue'
import { type BreadcrumbItem } from '@/types'
import QuestionForm from './components/QuestionForm.vue'
import QuestionsList from './components/QuestionsList.vue'
import QuizSettingsForm from './components/QuizSettingsForm.vue'

interface QuizOption {
    id?: number
    option_text: string
    is_correct: boolean
}

interface QuizQuestion {
    id: number
    question: string
    type: string
    sort_order: number
    options: QuizOption[]
}

interface Quiz {
    id: number
    title: string
    description: string | null
    passing_score: number
    time_limit_minutes: number | null
    max_attempts: number
    is_active: boolean
    category_id: number
    questions: QuizQuestion[]
}

interface Category {
    id: number
    title: string
    parent_id: number | null
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Quiz Management', href: '/quiz-management' },
    { title: 'Edit Quiz', href: '#' },
]

const props = defineProps<{
    quiz: Quiz
    categories: Category[]
}>()

const form = useForm({
    title: props.quiz.title,
    description: props.quiz.description ?? '',
    category_id: props.quiz.category_id,
    passing_score: props.quiz.passing_score,
    time_limit_minutes: props.quiz.time_limit_minutes ?? '',
    max_attempts: props.quiz.max_attempts,
    is_active: props.quiz.is_active,
})

// Question form
const showQuestionForm = ref(false)
const editingQuestionId = ref<number | null>(null)
const questionForm = useForm({
    question: '',
    type: 'multiple_choice' as string,
    options: [
        { option_text: '', is_correct: false },
        { option_text: '', is_correct: false },
    ] as QuizOption[],
})

function openNewQuestion() {
    editingQuestionId.value = null
    questionForm.reset()
    questionForm.question = ''
    questionForm.type = 'multiple_choice'
    questionForm.options = [
        { option_text: '', is_correct: false },
        { option_text: '', is_correct: false },
    ]
    showQuestionForm.value = true
}

function openEditQuestion(q: QuizQuestion) {
    editingQuestionId.value = q.id
    questionForm.question = q.question
    questionForm.type = q.type
    questionForm.options = q.options.map(o => ({
        id: o.id,
        option_text: o.option_text,
        is_correct: o.is_correct,
    }))
    showQuestionForm.value = true
}



function submitQuiz() {
    form.put(route('quizzes-management.update', props.quiz.id))
}

function submitQuestion() {
    if (editingQuestionId.value) {
        questionForm.put(route('quizzes-management.questions.update', [props.quiz.id, editingQuestionId.value]), {
            onSuccess: () => { showQuestionForm.value = false }
        })
    } else {
        questionForm.post(route('quizzes-management.questions.store', props.quiz.id), {
            onSuccess: () => { showQuestionForm.value = false }
        })
    }
}

function deleteQuestion(id: number) {
    if (confirm('Delete this question?')) {
        router.delete(route('quizzes-management.questions.destroy', [props.quiz.id, id]))
    }
}
</script>

<template>
    <Head :title="`Edit: ${quiz.title}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-3 max-w-8xl mx-auto">
            <Link :href="route('quizzes-management.index')" class="inline-flex items-center gap-1 text-sm text-blue-600 hover:underline mb-4">
                <ArrowLeft class="w-4 h-4" /> Back to Quizzes
            </Link>

            <QuizSettingsForm
                v-model:form="form"
                :categories="props.categories"
                :saving="form.processing"
                @submit="submitQuiz"
            />
            <!-- Questions -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Questions ({{ quiz.questions.length }})</h2>
                    <button @click="openNewQuestion" class="inline-flex items-center gap-1 px-3 py-1.5 text-sm bg-green-600 text-white rounded hover:bg-green-700">
                        <Plus class="w-4 h-4" /> Add Question
                    </button>
                </div>

                <QuestionForm
                    v-if="showQuestionForm"
                    :question-form="questionForm"
                    :editing="editingQuestionId !== null"
                    :submitting="questionForm.processing"
                    @update:question-form="Object.assign(questionForm, $event)"
                    @submit="submitQuestion"
                    @cancel="showQuestionForm = false"
                />

                <QuestionsList
                    :questions="quiz.questions"
                    :show-form="showQuestionForm"
                    @edit="openEditQuestion"
                    @delete="deleteQuestion"
                />
            </div>
        </div>
    </AppLayout>
</template>
