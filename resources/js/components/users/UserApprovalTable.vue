<script setup lang="ts">
import { CheckCircle, Users, UserCheck, UserX, XCircle } from '@lucide/vue'

interface User {
    id: number
    name: string
    email: string
    status: string
    created_at: string
    roles: Array<{ name: string }>
}

interface UserPaginator {
    data: User[]
    current_page: number
    last_page: number
    per_page: number
    total: number
}

const props = defineProps<{ users: UserPaginator; currentStatus: string }>()
const selectedIds = defineModel<number[]>('selectedIds', { required: true })
const emit = defineEmits<{
    approve: [id: number]
    reject: [id: number]
    deactivate: [id: number]
    activate: [id: number]
    page: [page: number]
}>()

function selectPendingUsers(event: Event) {
    const checked = (event.target as HTMLInputElement).checked
    selectedIds.value = checked
        ? props.users.data.filter((user) => user.status === 'pending').map((user) => user.id)
        : []
}
</script>

<template>
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th v-if="currentStatus === 'pending'" class="px-4 py-3 text-left">
                            <input type="checkbox" @change="selectPendingUsers" />
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Role</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Registered</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50">
                        <td v-if="currentStatus === 'pending'" class="px-4 py-3">
                            <input type="checkbox" :value="user.id" v-model="selectedIds" />
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ user.name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ user.email }}</td>
                        <td class="px-4 py-3">
                            <span :class="[
                                'text-xs font-medium px-2 py-1 rounded-full',
                                user.status === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                user.status === 'approved' ? 'bg-green-100 text-green-700' :
                                user.status === 'rejected' ? 'bg-red-100 text-red-700' :
                                'bg-gray-100 text-gray-700'
                            ]">{{ user.status }}</span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ user.roles?.map(role => role.name).join(', ') || '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ user.created_at }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-center gap-2">
                                <button v-if="user.status === 'pending'" @click="emit('approve', user.id)" class="p-1.5 bg-green-500 text-white rounded hover:bg-green-600" title="Approve">
                                    <CheckCircle class="w-4 h-4" />
                                </button>
                                <button v-if="user.status === 'pending'" @click="emit('reject', user.id)" class="p-1.5 bg-red-500 text-white rounded hover:bg-red-600" title="Reject">
                                    <XCircle class="w-4 h-4" />
                                </button>
                                <button v-if="user.status === 'approved'" @click="emit('deactivate', user.id)" class="p-1.5 bg-yellow-500 text-white rounded hover:bg-yellow-600" title="Deactivate">
                                    <UserX class="w-4 h-4" />
                                </button>
                                <button v-if="user.status === 'inactive'" @click="emit('activate', user.id)" class="p-1.5 bg-green-500 text-white rounded hover:bg-green-600" title="Activate">
                                    <UserCheck class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="users.data.length === 0" class="text-center py-12">
            <Users class="w-12 h-12 text-gray-300 mx-auto mb-4" />
            <p class="text-gray-500">No users found.</p>
        </div>
    </div>

    <div v-if="users.last_page > 1" class="mt-6 flex justify-center gap-2">
        <button
            v-for="page in users.last_page"
            :key="page"
            @click="emit('page', page)"
            :class="['px-3 py-1 rounded text-sm', page === users.current_page ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200']"
        >{{ page }}</button>
    </div>
</template>
