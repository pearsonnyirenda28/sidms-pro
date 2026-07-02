<template>
  <AppLayout title="System Health">
    <div class="max-w-4xl mx-auto px-4 py-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">💾 System Health</h1>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="(item, key) in health" :key="key" class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-5">
          <div class="flex items-center justify-between mb-2">
            <h3 class="font-semibold text-gray-900 dark:text-white capitalize">{{ key.replace('_',' ') }}</h3>
            <span class="text-xs px-2 py-0.5 rounded-full" :class="statusClass(item.status)">{{ item.status }}</span>
          </div>
          <div class="text-sm text-gray-500 space-y-1">
            <div v-for="(v, k) in item" :key="k" v-show="k !== 'status'">{{ k.replace('_',' ') }}: <span class="text-gray-700 dark:text-gray-300 font-medium">{{ v }}</span></div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ health: Object });
function statusClass(s) {
  return { healthy:'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400',
           warning:'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700 dark:text-yellow-400',
           error:'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400',
           available:'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400',
           unavailable:'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400' }[s] ?? '';
}
</script>
