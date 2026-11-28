<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { ArrowLeft, AlertCircle, RotateCcw, Layers3, ShieldCheck } from '@lucide/vue'
import { ref, computed } from 'vue'
import { type BreadcrumbItem } from '@/types'
import DocumentBatchForm from '@/components/documents/DocumentBatchForm.vue'
import DocumentBatchActions from '@/components/documents/DocumentBatchActions.vue'
import UploadProgressBar from '@/components/documents/UploadProgressBar.vue'
import { useChunkUpload, CHUNK_UPLOAD_THRESHOLD } from '@/composables/useChunkUpload'
import type { UploadProgress } from '@/composables/useChunkUpload'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Batch Create Documents',
        href: '/documents',
    },
]

const page = usePage()
const categories = page.props.categories as any[]

const form = useForm({
    doc_upload: [] as File[],
    category_id: '',
    description: '',
})

const zipForm = useForm({
    zip_file: null as File | null,
    category_id: '',
    description: '',
})

const selectedFiles = ref<File[]>([])
const errors = ref<string[]>([])
const fileErrors = ref<Record<number, string>>({})
const isDragging = ref(false)
const activeTab = ref<'files' | 'zip'>('files')

// Chunked upload state
const { progress, isUploading, lastUploadId, upload, resume, cancel, reset } = useChunkUpload()
const batchProgress = ref<UploadProgress | null>(null)
const batchStatus = ref('')
const batchTotalFiles = ref(0)
const batchUploadedFiles = ref(0)
const uploadSummary = ref<{ success: number; failed: number; failedFiles: string[] } | null>(null)

// Track failed files for retry (keyed by original index)
interface FailedFile {
    file: File
    index: number
    uploadId: string | null // non-null means a chunked upload was started (resume possible)
    error: string
}
const failedFilesMap = ref<Map<number, FailedFile>>(new Map())
const isRetrying = ref(false)

// ZIP upload state
const zipUploading = ref(false)
const zipProgress = ref('')

const showFileErrors = computed(() => Object.keys(fileErrors.value).length > 0)

function fileNameWithoutExt(name: string): string {
    return name.replace(/\.[^/.]+$/, '')
}

function getCsrfToken(): string {
    return decodeURIComponent(
        (document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''),
    )
}

function fileMetadata(file: File) {
    return {
        doc_name: fileNameWithoutExt(file.name),
        doc_title: fileNameWithoutExt(file.name),
        category_id: form.category_id,
        description: form.description || undefined,
    }
}

async function submitFiles() {
    if (selectedFiles.value.length === 0) {
        errors.value = ['Please select at least one file.']
        return
    }

    // If any file is large, use chunked upload for each
    const totalBytes = selectedFiles.value.reduce((total, file) => total + file.size, 0)
    if (hasLargeFiles(selectedFiles.value) || totalBytes > CHUNK_UPLOAD_THRESHOLD) {
        await submitFilesIndividually(selectedFiles.value)
        return
    }

    // All files are small — use the normal batch upload
    form.doc_upload = selectedFiles.value

    form.post(route('documents.batch.store'), {
        forceFormData: true,
        onSuccess: () => {
            selectedFiles.value = []
            form.reset()
        },
    })
}

async function submitFilesIndividually(filesToUpload: File[]) {
    batchTotalFiles.value = filesToUpload.length
    batchUploadedFiles.value = 0
    errors.value = []
    fileErrors.value = {}
    uploadSummary.value = null
    failedFilesMap.value = new Map()

    const newFailed = new Map<number, FailedFile>()

    for (let i = 0; i < filesToUpload.length; i++) {
        const file = filesToUpload[i]
        batchStatus.value = `Uploading file ${i + 1} of ${filesToUpload.length}: ${file.name}`

        try {
            if (file.size > CHUNK_UPLOAD_THRESHOLD) {
                // Use chunked upload for large files
                await upload(
                    file,
                    fileMetadata(file),
                    (p) => {
                        batchProgress.value = { ...p }
                    },
                )
            } else {
                // Use normal upload for small files
                await uploadSingleFile(file)
            }

            batchUploadedFiles.value++
        } catch (err: any) {
            if (progress.value.status === 'cancelled') break

            const msg = err.message || `Failed to upload ${file.name}`
            fileErrors.value[i] = msg

            // Store uploadId if it was a chunked upload (enables resume)
            const uploadId = file.size > CHUNK_UPLOAD_THRESHOLD ? lastUploadId.value : null
            newFailed.set(i, { file, index: i, uploadId, error: msg })
        }
    }

    failedFilesMap.value = newFailed
    batchStatus.value = `${batchUploadedFiles.value} of ${batchTotalFiles.value} files queued for processing.`
    batchProgress.value = null
    reset()

    const failedFileNames = Array.from(newFailed.values()).map((f) => f.file.name)

    uploadSummary.value = {
        success: batchUploadedFiles.value,
        failed: failedFileNames.length,
        failedFiles: failedFileNames,
    }

    // Automatically retry failed files once, using resume for interrupted chunks.
    if (failedFileNames.length > 0) {
        batchStatus.value = 'Retrying failed files automatically...'
        await retryFailedFiles()
        return
    }

    selectedFiles.value = []
    form.reset()
}

/**
 * Retry only the files that failed in the previous attempt.
 * For chunked uploads that have an upload_id, uses resume() to skip
 * already-uploaded chunks. Otherwise re-uploads from scratch.
 */
async function retryFailedFiles() {
    const failed = Array.from(failedFilesMap.value.values())
    if (failed.length === 0) return

    isRetrying.value = true
    const newFailed = new Map<number, FailedFile>()

    batchTotalFiles.value = failed.length
    batchUploadedFiles.value = 0
    errors.value = []
    fileErrors.value = {}
    uploadSummary.value = null

    for (let i = 0; i < failed.length; i++) {
        const entry = failed[i]
        const file = entry.file
        batchStatus.value = `Retrying file ${i + 1} of ${failed.length}: ${file.name}`

        try {
            if (file.size > CHUNK_UPLOAD_THRESHOLD) {
                if (entry.uploadId) {
                    // Resume interrupted chunked upload
                    batchStatus.value = `Resuming file ${i + 1} of ${failed.length}: ${file.name}`
                    await resume(
                        entry.uploadId,
                        file,
                        fileMetadata(file),
                        (p) => {
                            batchProgress.value = { ...p }
                        },
                    )
                } else {
                    // No upload_id available — restart from scratch
                    await upload(
                        file,
                        fileMetadata(file),
                        (p) => {
                            batchProgress.value = { ...p }
                        },
                    )
                }
            } else {
                await uploadSingleFile(file)
            }

            batchUploadedFiles.value++
        } catch (err: any) {
            if (progress.value.status === 'cancelled') break

            const msg = err.message || `Failed to upload ${file.name}`
            fileErrors.value[entry.index] = msg

            // Preserve the upload_id if this was a chunked upload
            const uploadId = file.size > CHUNK_UPLOAD_THRESHOLD ? lastUploadId.value : null
            newFailed.set(entry.index, { file, index: entry.index, uploadId, error: msg })
        }
    }

    failedFilesMap.value = newFailed
    batchStatus.value = `Retry complete: ${batchUploadedFiles.value} file(s) queued; ${newFailed.size} still failed.`
    batchProgress.value = null
    reset()
    isRetrying.value = false

    const failedFileNames = Array.from(newFailed.values()).map((f) => f.file.name)

    uploadSummary.value = {
        success: batchUploadedFiles.value,
        failed: failedFileNames.length,
        failedFiles: failedFileNames,
    }

    // Clear errors for successfully retried files
    const remainingErrors: Record<number, string> = {}
    for (const entry of newFailed.values()) {
        remainingErrors[entry.index] = entry.error
    }
    fileErrors.value = remainingErrors

    if (failedFileNames.length === 0) {
        selectedFiles.value = []
        form.reset()
    }
}

async function uploadSingleFile(file: File): Promise<void> {
    const formData = new FormData()
    formData.append('doc_upload', file)
    formData.append('doc_name', fileNameWithoutExt(file.name))
    formData.append('doc_title', fileNameWithoutExt(file.name))
    formData.append('category_id', form.category_id)
    if (form.description) formData.append('description', form.description)

    const res = await fetch(route('documents.store'), {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-XSRF-TOKEN': getCsrfToken(),
        },
        credentials: 'same-origin',
    })

    if (!res.ok) {
        const body = await res.json().catch(() => ({}))
        throw new Error(body.message || `Failed to upload ${file.name}`)
    }

    batchProgress.value = {
        uploadedBytes: file.size,
        totalBytes: file.size,
        percent: 100,
        uploadedChunks: 0,
        totalChunks: 0,
        currentChunk: 0,
        status: 'uploading',
        error: null,
        speed: 0,
        estimatedTimeLeft: 0,
    }
}

function hasLargeFiles(files: File[]): boolean {
    return files.some((f) => f.size > CHUNK_UPLOAD_THRESHOLD)
}

async function submitZip() {
    if (!zipForm.zip_file) return

    zipUploading.value = true
    zipProgress.value = 'Uploading ZIP file…'

    zipForm.post(route('documents.batch.zip'), {
        forceFormData: true,
        onFinish: () => {
            zipUploading.value = false
            zipProgress.value = ''
        },
        onSuccess: () => {
            zipForm.reset()
        },
    })
}

const handleCancel = () => {
    cancel()
    batchProgress.value = null
    batchStatus.value = 'Upload cancelled.'
}
</script>

<template>
    <Head title="Batch Create Documents" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:py-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <Link
                    :href="route('documents.index')"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Back to documents
                </Link>
                <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:ring-blue-900">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    Up to 50 files per batch
                </span>
            </div>

            <header class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950 px-6 py-7 text-white shadow-lg sm:px-8 sm:py-9">
                <div class="absolute -right-8 -top-14 h-56 w-56 rounded-full bg-blue-500/20 blur-3xl" />
                <div class="relative flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/15">
                        <Layers3 class="h-6 w-6 text-blue-200" />
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">Document library</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Batch create documents</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Upload multiple files at once or import a ZIP archive. Choose a category and add one shared description for the batch.</p>
                    </div>
                </div>
            </header>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900">

            <DocumentBatchForm
                :categories="categories"
                v-model:active-tab="activeTab"
                v-model:form="form"
                v-model:zip-form="zipForm"
                v-model:selected-files="selectedFiles"
                v-model:errors="errors"
                v-model:file-errors="fileErrors"
                v-model:is-dragging="isDragging"
            />

            </section>

            <!-- Per-file errors -->
            <div v-if="showFileErrors" class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/40">
                <div class="flex items-start gap-2">
                    <AlertCircle class="w-5 h-5 text-red-500 mt-0.5 shrink-0" />
                    <div>
                        <p class="text-sm font-semibold text-red-800 dark:text-red-200">Some files failed to upload</p>
                        <ul class="mt-1 list-inside list-disc text-sm text-red-700 dark:text-red-300">
                            <li v-for="(msg, idx) in fileErrors" :key="idx">{{ msg }}</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Batch upload progress (chunked) -->
            <div v-if="batchStatus" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                    {{ batchStatus }}
                    <span v-if="batchTotalFiles > 1">
                        ({{ batchUploadedFiles }}/{{ batchTotalFiles }})
                    </span>
                </div>
                <UploadProgressBar
                    v-if="batchProgress"
                    :progress="batchProgress"
                    @cancel="handleCancel"
                />
            </div>

            <!-- ZIP upload progress -->
            <div v-if="zipUploading" class="mb-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3">
                        <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-blue-600"></div>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ zipProgress }}</span>
                    </div>
                </div>
            </div>

            <!-- Post-upload summary with retry button -->
            <div v-if="uploadSummary" :class="uploadSummary.failed > 0 ? 'rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40' : 'rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900 dark:bg-green-950/40'">
                <div class="flex items-start gap-2">
                    <AlertCircle v-if="uploadSummary.failed > 0" class="w-5 h-5 text-amber-500 mt-0.5 shrink-0" />
                    <div class="flex-1">
                        <p class="text-sm font-semibold" :class="uploadSummary.failed > 0 ? 'text-amber-800 dark:text-amber-200' : 'text-green-800 dark:text-green-200'">
                            {{ uploadSummary.success }} queued for processing<span v-if="uploadSummary.failed > 0">, {{ uploadSummary.failed }} failed</span>.
                        </p>
                        <ul class="mt-1 list-inside list-disc text-sm text-amber-700 dark:text-amber-300">
                            <li v-for="name in uploadSummary.failedFiles" :key="name">{{ name }}</li>
                        </ul>
                        <div class="flex items-center gap-3 mt-3">
                            <Link :href="route('documents.index')" class="text-sm underline">View document library</Link>
                            <button
                                type="button"
                                @click="retryFailedFiles"
                                :disabled="isRetrying || isUploading"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded disabled:opacity-50"
                            >
                                <RotateCcw class="w-3.5 h-3.5" :class="{ 'animate-spin': isRetrying }" />
                                {{ isRetrying ? 'Retrying...' : 'Retry failed files' }}
                            </button>
                            <button
                                type="button"
                                @click="uploadSummary = null; failedFilesMap.clear()"
                                class="text-sm text-amber-800 underline hover:text-amber-900"
                            >
                                Dismiss
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <DocumentBatchActions
                :active-tab="activeTab"
                :form-processing="form.processing || isUploading || isRetrying"
                :zip-form-processing="zipForm.processing || zipUploading"
                :selected-files-count="selectedFiles.length"
                :zip-form-has-file="!!zipForm.zip_file"
                @submit-files="submitFiles"
                @submit-zip="submitZip"
            />
        </div>
    </AppLayout>
</template>
