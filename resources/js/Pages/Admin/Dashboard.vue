<template>
    <AppLayout title="Admin Dashboard">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold">Total Users</h3>
                        <p class="text-3xl">{{ stats.total_users }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold">Active Users</h3>
                        <p class="text-3xl">{{ stats.active_users }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold">Total Files</h3>
                        <p class="text-3xl">{{ stats.total_files }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold">Storage Used</h3>
                        <p class="text-3xl">{{ formatSize(stats.total_storage) }}</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold mb-4">Recent Users</h3>
                        <ul>
                            <li v-for="user in recentUsers" :key="user.id" class="py-2 border-b">
                                {{ user.name }} ({{ user.email }})
                            </li>
                        </ul>
                    </div>
                    <div class="bg-white dark:bg-gray-800 p-6 rounded shadow">
                        <h3 class="text-lg font-semibold mb-4">Recent Files</h3>
                        <ul>
                            <li v-for="file in recentFiles" :key="file.id" class="py-2 border-b">
                                {{ file.original_name }} - {{ file.uploader?.name }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ stats: Object, recentUsers: Array, recentFiles: Array });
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
</script>