<template>
  <AppLayout :title="incident.title">
    <div class="max-w-2xl mx-auto px-4 py-6">
      <div class="flex items-center gap-2 mb-2">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ incident.title }}</h1>
        <span v-if="incident.is_confidential" class="text-xs bg-red-600 text-white px-2 py-0.5 rounded-full">🔒 Confidential</span>
      </div>
      <p class="text-gray-500 text-sm mb-6 font-mono">{{ incident.incident_number }}</p>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-2xl p-6 space-y-4 text-sm">
        <p class="text-gray-700 dark:text-gray-300">{{ incident.description }}</p>
        <div class="grid grid-cols-2 gap-4 pt-4 border-t dark:border-gray-700">
          <div><span class="text-gray-400">Type</span><p class="text-gray-800 dark:text-gray-200">{{ incident.incident_type }}</p></div>
          <div><span class="text-gray-400">Location</span><p class="text-gray-800 dark:text-gray-200">{{ incident.location }}</p></div>
          <div><span class="text-gray-400">Priority</span><p class="text-gray-800 dark:text-gray-200 capitalize">{{ incident.priority }}</p></div>
          <div><span class="text-gray-400">Status</span><p class="text-gray-800 dark:text-gray-200 capitalize">{{ incident.status }}</p></div>
          <div><span class="text-gray-400">Officer</span><p class="text-gray-800 dark:text-gray-200">{{ incident.officer?.full_name }}</p></div>
          <div><span class="text-gray-400">Date</span><p class="text-gray-800 dark:text-gray-200">{{ new Date(incident.incident_date).toLocaleString() }}</p></div>
        </div>
      </div>

      <div v-if="incident.evidence?.length" class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-2xl p-6 mt-4">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-3">📎 Evidence</h2>
        <div v-for="e in incident.evidence" :key="e.id" class="text-sm text-gray-600 dark:text-gray-400 py-1">{{ e.file_name }}</div>
      </div>

      <div class="flex gap-2 mt-6">
        <select v-model="status" @change="updateStatus" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
          <option value="open">Open</option><option value="investigating">Investigating</option>
          <option value="pending_review">Pending Review</option><option value="resolved">Resolved</option><option value="closed">Closed</option>
        </select>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
const props = defineProps({ incident: Object });
const status = ref(props.incident.status);
async function updateStatus() {
  await fetch(`/police/${props.incident.id}/status`, {
    method:'PATCH',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content},
    body: JSON.stringify({ status: status.value }),
  });
  router.reload();
}
</script>
