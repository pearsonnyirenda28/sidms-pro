<template>
  <AppLayout title="Meter Readings">
    <div class="max-w-6xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">💧 Meter Readings</h1>
        <div class="flex gap-2">
          <a href="/meters/export/csv" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">⬇ Export CSV</a>
          <Link href="/meters/create" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ New Reading</Link>
        </div>
      </div>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
          <thead><tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-500">
            <th class="px-4 py-3 text-left">Meter #</th><th class="px-4 py-3 text-left">Customer</th>
            <th class="px-4 py-3 text-left">Department</th><th class="px-4 py-3 text-right">Consumption</th>
            <th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Actions</th>
          </tr></thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
            <tr v-for="r in readings.data" :key="r.id">
              <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">{{ r.meter_number }}</td>
              <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ r.customer_name }}</td>
              <td class="px-4 py-3 text-gray-500">{{ r.department?.name }}</td>
              <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ r.consumption }}</td>
              <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">${{ r.amount_due }}</td>
              <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full" :class="statusClass(r.status)">{{ r.status }}</span></td>
              <td class="px-4 py-3 text-right">
                <button v-if="r.status==='pending'" @click="approve(r)" class="text-xs text-green-600 hover:underline">Approve</button>
              </td>
            </tr>
            <tr v-if="!readings.data.length"><td colspan="7" class="px-4 py-12 text-center text-gray-400">No readings yet.</td></tr>
          </tbody>
        </table>
      </div>
      <div v-if="readings.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in readings.last_page" :key="p" :href="`/meters?page=${p}`" class="px-3 py-1.5 rounded text-sm" :class="p===readings.current_page?'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">{{ p }}</Link>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ readings: Object, filters: Object });
const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
function statusClass(s){ return {pending:'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700',approved:'bg-green-100 dark:bg-green-900/40 text-green-700',billed:'bg-blue-100 dark:bg-blue-900/40 text-blue-700',paid:'bg-green-100 dark:bg-green-900/40 text-green-700',rejected:'bg-red-100 dark:bg-red-900/40 text-red-700'}[s] ?? ''; }
async function approve(r) {
  await fetch(`/meters/${r.id}/approve`, { method:'POST', headers:{'X-CSRF-TOKEN':csrf()} });
  router.reload();
}
</script>
