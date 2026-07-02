<template>
  <AppLayout title="Super Admin Dashboard">
    <div class="max-w-7xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">⚙️ Super User Dashboard</h1>
          <p class="text-gray-500 text-sm mt-1">Global system governance — full authority</p>
        </div>
      </div>

      <!-- Tamper alert banner -->
      <div v-if="stats.tampered_docs > 0" class="mb-6 bg-red-100 dark:bg-red-950/40 border border-red-300 dark:border-red-800 rounded-xl p-4 flex items-center gap-3">
        <span class="text-2xl">🚨</span>
        <p class="text-sm text-red-700 dark:text-red-300 font-medium">
          {{ stats.tampered_docs }} document(s) failed integrity verification (SHA-256 mismatch). Review immediately.
        </p>
      </div>

      <!-- Stats grid -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div v-for="c in cards" :key="c.label" class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-4">
          <div class="flex items-center justify-between">
            <span class="text-2xl">{{ c.icon }}</span>
            <span class="text-2xl font-bold text-gray-900 dark:text-white">{{ c.value }}</span>
          </div>
          <div class="mt-2 text-sm text-gray-500">{{ c.label }}</div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Departments -->
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6">
          <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">🏛 Departments</h2>
          <table class="w-full text-sm">
            <thead><tr class="text-gray-400 border-b dark:border-gray-700"><th class="pb-2 text-left">Name</th><th class="pb-2 text-right">Users</th></tr></thead>
            <tbody>
              <tr v-for="d in departmentStats" :key="d.id" class="border-b dark:border-gray-700/50">
                <td class="py-2 text-gray-800 dark:text-gray-200">{{ d.name }}</td>
                <td class="py-2 text-right text-gray-500">{{ d.users_count }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Login activity -->
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6">
          <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">🔐 Recent Logins</h2>
          <div class="space-y-2 max-h-64 overflow-y-auto">
            <div v-for="u in loginActivity" :key="u.id" class="flex justify-between text-sm py-1 border-b dark:border-gray-700/40">
              <div><div class="text-gray-800 dark:text-gray-200">{{ u.full_name }}</div><div class="text-gray-400 text-xs">{{ u.last_login_ip }}</div></div>
              <div class="text-gray-400 text-xs">{{ timeAgo(u.last_login_at) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Emergency controls -->
      <div class="bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800/50 rounded-xl p-6 mb-8">
        <h2 class="text-lg font-semibold text-red-600 dark:text-red-400 mb-4">🚨 Emergency Controls</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
          <Link :href="route('super.users.index')" class="bg-white dark:bg-gray-800 hover:bg-red-50 dark:hover:bg-red-900/30 border dark:border-gray-700 rounded-lg p-3 text-center text-sm transition">🚫 Manage Users</Link>
          <Link :href="route('departments.index')" class="bg-white dark:bg-gray-800 hover:bg-orange-50 dark:hover:bg-orange-900/30 border dark:border-gray-700 rounded-lg p-3 text-center text-sm transition">❄️ Departments</Link>
          <Link :href="route('super.system-health')" class="bg-white dark:bg-gray-800 hover:bg-blue-50 dark:hover:bg-blue-900/30 border dark:border-gray-700 rounded-lg p-3 text-center text-sm transition">💾 System Health</Link>
          <Link :href="route('super.audit-logs')" class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border dark:border-gray-700 rounded-lg p-3 text-center text-sm transition">📋 Audit Logs</Link>
        </div>
      </div>

      <!-- Recent activity -->
      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6">
        <div class="flex justify-between mb-4">
          <h2 class="text-lg font-semibold text-gray-900 dark:text-white">📋 Recent System Activity</h2>
          <Link :href="route('super.audit-logs')" class="text-sm text-blue-500">View All →</Link>
        </div>
        <table class="w-full text-sm">
          <tbody>
            <tr v-for="log in recentActivity.slice(0,15)" :key="log.id" class="border-b dark:border-gray-700/40">
              <td class="py-1.5 text-gray-600 dark:text-gray-300">{{ log.causer?.full_name ?? 'System' }}</td>
              <td class="py-1.5 text-gray-400 truncate max-w-xs">{{ log.description }}</td>
              <td class="py-1.5 text-right text-gray-400 text-xs">{{ timeAgo(log.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { route } from 'ziggy-js';

const props = defineProps({
  stats: Object, departmentStats: Array, recentActivity: Array, loginActivity: Array,
});

const cards = computed(() => [
  { label:'Total Users', value: props.stats.total_users, icon:'👥' },
  { label:'Active Users', value: props.stats.active_users, icon:'✅' },
  { label:'Departments', value: props.stats.total_departments, icon:'🏛' },
  { label:'Pending Approvals', value: props.stats.pending_approvals, icon:'⏳' },
  { label:'OCR Documents', value: props.stats.total_documents, icon:'📄' },
  { label:'Pending OCR', value: props.stats.pending_ocr, icon:'⏱' },
  { label:'Failed OCR', value: props.stats.failed_ocr, icon:'❌' },
  { label:'Tampered Docs', value: props.stats.tampered_docs, icon:'⚠️' },
]);

function timeAgo(ts) {
  if (!ts) return '—';
  const diff = Math.floor((Date.now() - new Date(ts).getTime())/1000);
  if (diff < 60) return 'just now';
  if (diff < 3600) return `${Math.floor(diff/60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
  return new Date(ts).toLocaleDateString();
}
</script>
