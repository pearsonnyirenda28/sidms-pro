<template>
  <AppLayout title="New Meter Reading">
    <div class="max-w-xl mx-auto px-4 py-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">💧 New Meter Reading</h1>
      <form @submit.prevent="form.post('/meters')" class="space-y-4 bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-2xl p-6">
        <input v-model="form.meter_number" placeholder="Meter number" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <input v-model="form.customer_name" placeholder="Customer name" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <input v-model="form.address" placeholder="Address" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <select v-model="form.department_id" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
          <option value="" disabled>Department…</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <div class="grid grid-cols-2 gap-3">
          <input v-model.number="form.previous_reading" type="number" step="0.01" placeholder="Previous reading" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
          <input v-model.number="form.current_reading" type="number" step="0.01" placeholder="Current reading" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <input v-model="form.reading_date" type="date" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
          <input v-model="form.billing_period" placeholder="e.g. 2026-06" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        </div>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white py-2.5 rounded-lg font-semibold text-sm">Submit Reading</button>
      </form>
    </div>
  </AppLayout>
</template>
<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ departments: Array });
const form = useForm({ meter_number:'', customer_name:'', address:'', department_id:'', previous_reading:0, current_reading:0, reading_date:'', billing_period:'' });
</script>
