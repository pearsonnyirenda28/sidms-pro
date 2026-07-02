<template>
  <AppLayout :title="`Meter ${reading.meter_number}`">
    <div class="max-w-xl mx-auto px-4 py-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">💧 {{ reading.meter_number }}</h1>
      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-2xl p-6 space-y-3 text-sm">
        <div class="flex justify-between"><span class="text-gray-400">Customer</span><span class="text-gray-800 dark:text-gray-200">{{ reading.customer_name }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Address</span><span class="text-gray-800 dark:text-gray-200">{{ reading.address }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Department</span><span class="text-gray-800 dark:text-gray-200">{{ reading.department?.name }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Previous → Current</span><span class="text-gray-800 dark:text-gray-200">{{ reading.previous_reading }} → {{ reading.current_reading }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Consumption</span><span class="text-gray-800 dark:text-gray-200">{{ reading.consumption }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Amount Due</span><span class="text-gray-800 dark:text-gray-200 font-semibold">${{ reading.amount_due }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Status</span><span class="text-gray-800 dark:text-gray-200">{{ reading.status }}</span></div>
        <div class="flex justify-between"><span class="text-gray-400">Read by</span><span class="text-gray-800 dark:text-gray-200">{{ reading.reader?.full_name }}</span></div>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ reading: Object });
</script>
