<template>
    <AppLayout title="System Logs">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold">Audit Logs</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Action</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Description</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">IP Address</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Time</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="log in logs.data" :key="log.id">
                                    <td class="px-6 py-4">{{ log.user?.name || 'System' }}</td>
                                    <td class="px-6 py-4">{{ log.action }}</td>
                                    <td class="px-6 py-4">{{ log.description }}</td>
                                    <td class="px-6 py-4">{{ log.ip_address || '-' }}</td>
                                    <td class="px-6 py-4">{{ formatDate(log.created_at) }}</td>
                                </tr>
                                <tr v-if="logs.data.length === 0">
                                    <td colspan="5" class="px-6 py-4 text-center">No logs found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4">
                        <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    logs: Object,
});

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleString();
}
</script>