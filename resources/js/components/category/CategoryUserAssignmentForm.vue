<script setup lang="ts">
interface User { id: number; name: string; email: string }
interface Paginator<T> { data: T[]; total: number }

defineProps<{ users: Paginator<User>; permissions: string[] }>()
const selectedUsers = defineModel<Record<number, string[]>>({ required: true })
const emit = defineEmits<{ submit: [assignments: Array<{ user_id: number; permissions: string[] }>] }>()

function toggleUser(userId: number) {
    if (selectedUsers.value[userId]) {
        const next = { ...selectedUsers.value }
        delete next[userId]
        selectedUsers.value = next
    } else {
        selectedUsers.value = { ...selectedUsers.value, [userId]: ['view'] }
    }
}

function togglePermission(userId: number, permission: string) {
    const current = selectedUsers.value[userId] ?? ['view']
    const permissions = current.includes(permission)
        ? current.filter(item => item !== permission)
        : [...current, permission]
    const next = { ...selectedUsers.value }
    if (permissions.length === 0) delete next[userId]
    else next[userId] = permissions
    selectedUsers.value = next
}

function submit() {
    const assignments = Object.entries(selectedUsers.value).map(([userId, permissions]) => ({
        user_id: Number(userId), permissions,
    }))
    if (assignments.length) emit('submit', assignments)
}
</script>

<template>
    <form class="rounded-[5px] border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900" @submit.prevent="submit">
        <h2 class="font-semibold">Assign users</h2>
        <p class="mt-1 text-xs text-slate-500">Check users to assign, then select permissions and save.</p>
        <div class="mt-4 max-h-80 overflow-y-auto space-y-2">
            <div v-for="user in users.data" :key="user.id" class="flex items-center justify-between rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" :checked="!!selectedUsers[user.id]" @change="toggleUser(user.id)" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-800" />
                    <div>
                        <div class="text-sm font-medium text-slate-900 dark:text-white">{{ user.name }}</div>
                        <div class="text-xs text-slate-500">{{ user.email }}</div>
                    </div>
                </label>
                <div v-if="selectedUsers[user.id]" class="flex flex-wrap gap-2">
                    <label v-for="permission in permissions" :key="permission" class="flex items-center gap-1 cursor-pointer">
                        <input type="checkbox" :checked="selectedUsers[user.id]?.includes(permission)" @change="togglePermission(user.id, permission)" class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-800" />
                        <span class="text-xs text-slate-600 dark:text-slate-400">{{ permission }}</span>
                    </label>
                </div>
            </div>
            <p v-if="!users.data.length" class="text-sm text-slate-400 text-center py-4">No available users.</p>
        </div>
        <div class="mt-4 flex items-center justify-between">
            <span class="text-xs text-slate-500">{{ users.total }} available users</span>
            <button type="submit" :disabled="Object.keys(selectedUsers).length === 0" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">Save selected</button>
        </div>
    </form>
</template>
