<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">File Details</h1>
                
                <div class="space-y-3">
                    <p><strong>Name:</strong> {{ file.original_name }}</p>
                    <p><strong>Size:</strong> {{ formatSize(file.file_size) }}</p>
                    <p><strong>Category:</strong> {{ file.category || 'Uncategorized' }}</p>
                    <p><strong>Uploaded:</strong> {{ formatDate(file.created_at) }}</p>
                    <p><strong>Description:</strong> {{ file.description || 'No description' }}</p>
                </div>

                <div class="mt-6 flex space-x-4">
                    <a :href="`/files/${file.id}/download`" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        Download
                    </a>
                    <Link href="/files" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Back to Files
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    file: Object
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
    return Math.round(size * 100) / 100 + ' ' + units[i];
}

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}
</script>