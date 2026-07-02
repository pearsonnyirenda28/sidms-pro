<template>
  <AppLayout title="Report Incident">
    <div class="max-w-xl mx-auto px-4 py-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">🚨 Report Incident</h1>
      <form @submit.prevent="form.post('/police')" class="space-y-4 bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-2xl p-6">
        <input v-model="form.title" placeholder="Incident title" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <textarea v-model="form.description" placeholder="Description" rows="4" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm"></textarea>
        <input v-model="form.incident_type" placeholder="Incident type" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <input v-model="form.location" placeholder="Location" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <input v-model="form.incident_date" type="datetime-local" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <select v-model="form.priority" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
          <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option>
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
          <input type="checkbox" v-model="form.is_confidential" class="rounded text-blue-600" /> Mark as confidential
        </label>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white py-2.5 rounded-lg font-semibold text-sm">Submit Report</button>
      </form>
    </div>
  </AppLayout>
</template>
<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
const form = useForm({ title:'', description:'', incident_type:'', location:'', incident_date:'', priority:'medium', is_confidential:false });
</script>
