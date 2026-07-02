<template>
    <AppLayout title="Manage Files">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                        <h2 class="text-xl font-bold">All Files</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Owner</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Size</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Category</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Uploaded</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="file in files.data" :key="file.id">
                                    <td class="px-6 py-4">{{ file.original_name }}</td>
                                    <td class="px-6 py-4">{{ file.uploader?.name || 'Unknown' }}</td>
                                    <td class="px-6 py-4">{{ formatSize(file.file_size) }}</td>
                                    <td class="px-6 py-4">{{ file.category || 'Uncategorized' }}</td>
                                    <td class="px-6 py-4">{{ formatDate(file.created_at) }}</td>
                                    <td class="px-6 py-4">
                                        <button @click="deleteFile(file)" class="text-red-600 hover:text-red-900">Delete</button>
                                    </td>
                                </tr>
                                <tr v-if="files.data.length === 0">
                                    <td colspan="6" class="px-6 py-4 text-center">No files found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4">
                        <Pagination :links="files.links" :from="files.from" :to="files.to" :total="files.total" />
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
    files: Object,
});

function formatSize(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let i = 0;
    while (size >= 1024 && i < units.length - 1) {
        size /= 1024;
        i++;
    }
    return size.toFixed(2) + ' ' + units[i];
}

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString();
}

function deleteFile(file) {
    if (confirm(`Delete "${file.original_name}"? This action cannot be undone.`)) {
        router.delete(`/admin/files/${file.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                // Flash message will appear automatically
            },
        });
    }
}
</script>