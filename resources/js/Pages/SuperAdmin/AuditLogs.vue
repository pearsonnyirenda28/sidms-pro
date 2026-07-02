<template>
  <AppLayout title="Audit Logs">
    <div class="max-w-6xl mx-auto px-4 py-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">📋 System Audit Logs</h1>
      <p class="text-gray-500 text-sm mb-6">Immutable record of every sensitive action across the system.</p>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
          <thead><tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-500">
            <th class="px-4 py-3 text-left">User</th><th class="px-4 py-3 text-left">Log</th>
            <th class="px-4 py-3 text-left">Description</th><th class="px-4 py-3 text-right">When</th>
          </tr></thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
            <tr v-for="log in logs.data" :key="log.id">
              <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ log.causer?.full_name ?? 'System' }}</td>
              <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">{{ log.log_name }}</span></td>
              <td class="px-4 py-3 text-gray-500">{{ log.description }}</td>
              <td class="px-4 py-3 text-right text-gray-400 text-xs">{{ new Date(log.created_at).toLocaleString() }}</td>
            </tr>
            <tr v-if="!logs.data.length"><td colspan="4" class="px-4 py-12 text-center text-gray-400">No log entries.</td></tr>
          </tbody>
        </table>
      </div>

      <div v-if="logs.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in logs.last_page" :key="p" :href="`/super/audit-logs?page=${p}`" class="px-3 py-1.5 rounded text-sm" :class="p===logs.current_page?'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">{{ p }}</Link>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ logs: Object });
</script>
