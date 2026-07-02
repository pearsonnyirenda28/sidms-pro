<template>
  <AppLayout :title="department.name">
    <div class="max-w-3xl mx-auto px-4 py-6">
      <div class="flex items-center gap-3 mb-6">
        <span class="w-4 h-4 rounded-full" :style="{ backgroundColor: department.color }"></span>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ department.name }}</h1>
      </div>
      <p class="text-gray-500 text-sm mb-6">{{ department.description }}</p>

      <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-4">
          <p class="text-xs text-gray-400">Head of Department</p>
          <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ department.hod?.full_name ?? '—' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-4">
          <p class="text-xs text-gray-400">Executive Boss</p>
          <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ department.boss?.full_name ?? '—' }}</p>
        </div>
      </div>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-3">👥 Staff ({{ department.users?.length ?? 0 }})</h2>
        <div class="space-y-2">
          <div v-for="u in department.users" :key="u.id" class="flex justify-between text-sm py-1 border-b dark:border-gray-700/40 last:border-0">
            <span class="text-gray-700 dark:text-gray-300">{{ u.full_name }}</span>
            <span class="text-gray-400 text-xs">{{ u.roles?.map(r=>r.name).join(', ') }}</span>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
defineProps({ department: Object });
</script>
