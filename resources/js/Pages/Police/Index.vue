<template>
  <AppLayout title="Police Incidents">
    <div class="max-w-6xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">🚨 Incident Reports</h1>
        <Link href="/police/create" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Report Incident</Link>
      </div>
      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
          <thead><tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-500">
            <th class="px-4 py-3 text-left">Incident #</th><th class="px-4 py-3 text-left">Title</th>
            <th class="px-4 py-3 text-left">Priority</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Date</th>
          </tr></thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
            <tr v-for="i in incidents.data" :key="i.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer" @click="router.visit(`/police/${i.id}`)">
              <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ i.incident_number }}</td>
              <td class="px-4 py-3 text-gray-800 dark:text-gray-200">{{ i.title }}</td>
              <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full" :class="priorityClass(i.priority)">{{ i.priority }}</span></td>
              <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full" :class="statusClass(i.status)">{{ i.status }}</span></td>
              <td class="px-4 py-3 text-right text-gray-400 text-xs">{{ new Date(i.incident_date).toLocaleDateString() }}</td>
            </tr>
            <tr v-if="!incidents.data.length"><td colspan="5" class="px-4 py-12 text-center text-gray-400">No incidents reported.</td></tr>
          </tbody>
        </table>
      </div>
      <div v-if="incidents.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in incidents.last_page" :key="p" :href="`/police?page=${p}`" class="px-3 py-1.5 rounded text-sm" :class="p===incidents.current_page?'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">{{ p }}</Link>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ incidents: Object, filters: Object });
function priorityClass(p){ return {low:'bg-gray-100 dark:bg-gray-700 text-gray-600',medium:'bg-blue-100 dark:bg-blue-900/40 text-blue-600',high:'bg-orange-100 dark:bg-orange-900/40 text-orange-600',critical:'bg-red-100 dark:bg-red-900/40 text-red-600'}[p] ?? ''; }
function statusClass(s){ return {open:'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700',investigating:'bg-blue-100 dark:bg-blue-900/40 text-blue-700',resolved:'bg-green-100 dark:bg-green-900/40 text-green-700',closed:'bg-gray-100 dark:bg-gray-700 text-gray-500'}[s] ?? ''; }
</script>
