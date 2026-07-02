<template>
    <AppLayout title="Analytics Dashboard">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow sm:rounded-lg p-6">
                    <h2 class="text-2xl font-bold mb-6">System Analytics</h2>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded">
                            <h3 class="text-lg font-semibold mb-2">File Uploads per Month</h3>
                            <canvas id="uploadsChart"></canvas>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded">
                            <h3 class="text-lg font-semibold mb-2">Storage Growth (MB)</h3>
                            <canvas id="storageChart"></canvas>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded">
                            <h3 class="text-lg font-semibold mb-2">New User Registrations</h3>
                            <canvas id="usersChart"></canvas>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded">
                            <h3 class="text-lg font-semibold mb-2">Daily Access (Last 30 days)</h3>
                            <canvas id="accessChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { onMounted } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    uploadsPerMonth: Array,
    storageGrowth: Array,
    userRegistrations: Array,
    dailyAccess: Array,
});

onMounted(() => {
    // Uploads chart
    new Chart(document.getElementById('uploadsChart'), {
        type: 'line',
        data: {
            labels: props.uploadsPerMonth.map(i => i.month),
            datasets: [{ label: 'Files', data: props.uploadsPerMonth.map(i => i.total), borderColor: 'blue' }]
        }
    });
    // Storage chart (convert bytes to MB)
    new Chart(document.getElementById('storageChart'), {
        type: 'line',
        data: {
            labels: props.storageGrowth.map(i => i.month),
            datasets: [{ label: 'MB', data: props.storageGrowth.map(i => (i.total_size / 1048576).toFixed(2)), borderColor: 'green' }]
        }
    });
    // Users chart
    new Chart(document.getElementById('usersChart'), {
        type: 'line',
        data: {
            labels: props.userRegistrations.map(i => i.month),
            datasets: [{ label: 'Users', data: props.userRegistrations.map(i => i.total), borderColor: 'orange' }]
        }
    });
    // Access chart
    new Chart(document.getElementById('accessChart'), {
        type: 'line',
        data: {
            labels: props.dailyAccess.map(i => i.date),
            datasets: [{ label: 'Accesses', data: props.dailyAccess.map(i => i.total), borderColor: 'red' }]
        }
    });
});
</script>