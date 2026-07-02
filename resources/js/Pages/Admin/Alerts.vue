<template>
    <AppLayout title="System Alerts">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold">System Alerts</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Message</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Severity</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Created</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="alert in alerts.data" :key="alert.id" :class="{ 'bg-yellow-50 dark:bg-yellow-900/20': !alert.is_read }">
                                    <td class="px-6 py-4">{{ alert.title }}</td>
                                    <td class="px-6 py-4">{{ alert.message }}</td>
                                    <td class="px-6 py-4">
                                        <span :class="{
                                            'text-red-600': alert.severity === 'high',
                                            'text-orange-600': alert.severity === 'medium',
                                            'text-blue-600': alert.severity === 'low',
                                        }">
                                            {{ alert.severity || 'normal' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span :class="alert.is_read ? 'text-green-600' : 'text-yellow-600'">
                                            {{ alert.is_read ? 'Read' : 'Unread' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">{{ formatDate(alert.created_at) }}</td>
                                    <td class="px-6 py-4">
                                        <button v-if="!alert.is_read" @click="markRead(alert)" class="text-blue-600 hover:text-blue-900">Mark as Read</button>
                                    </td>
                                </tr>
                                <tr v-if="alerts.data.length === 0">
                                    <td colspan="6" class="px-6 py-4 text-center">No alerts found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4">
                        <Pagination :links="alerts.links" :from="alerts.from" :to="alerts.to" :total="alerts.total" />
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
    alerts: Object,
});

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleString();
}

function markRead(alert) {
    router.post(`/admin/alerts/${alert.id}/read`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            alert.is_read = true; // optimistic update
        },
    });
}
</script>