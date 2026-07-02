<template>
    <AppLayout title="Manage Users">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold">Users</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Active</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Admin</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="user in users.data" :key="user.id">
                                    <td class="px-6 py-4">{{ user.name }}</td>
                                    <td class="px-6 py-4">{{ user.email }}</td>
                                    <td class="px-6 py-4">
                                        <select v-model="user.role_name" @change="updateRole(user)" class="border rounded p-1 dark:bg-gray-700">
                                            <option v-for="r in ['admin','hod','user']" :value="r">{{ r }}</option>
                                        </select>
                                    </td>
                                    <td class="px-6 py-4">
                                        <input type="checkbox" :checked="user.is_active" @change="toggleActive(user)" class="rounded" />
                                    </td>
                                    <td class="px-6 py-4">
                                        <input type="checkbox" :checked="user.is_admin" @change="toggleAdmin(user)" class="rounded" />
                                    </td>
                                    <td class="px-6 py-4">
                                        <button @click="deleteUser(user)" class="text-red-600 hover:text-red-800">Delete</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4">
                        <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    users: Object,
});

function updateRole(user) {
    router.put(`/admin/users/${user.id}`, { role: user.role_name }, { preserveScroll: true });
}

function toggleActive(user) {
    router.put(`/admin/users/${user.id}`, { is_active: !user.is_active }, { preserveScroll: true });
}

function toggleAdmin(user) {
    router.put(`/admin/users/${user.id}`, { is_admin: !user.is_admin }, { preserveScroll: true });
}

function deleteUser(user) {
    if (confirm(`Delete user "${user.name}"?`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
}
</script>