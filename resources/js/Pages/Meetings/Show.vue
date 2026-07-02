<template>
  <AppLayout :title="meeting.title">
    <div class="max-w-3xl mx-auto px-4 py-6">
      <div class="flex items-start justify-between mb-6">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ meeting.title }}</h1>
            <span class="text-xs px-2 py-0.5 rounded-full" :class="statusBadge(meeting.status)">{{ meeting.status }}</span>
          </div>
          <p class="text-gray-500 text-sm mt-1">{{ meeting.meeting_code }}</p>
        </div>
        <div class="flex gap-2">
          <button v-if="meeting.status==='live'" @click="join" class="bg-red-600 hover:bg-red-500 text-white text-sm px-4 py-2 rounded-lg font-semibold animate-pulse">🔴 Join Live</button>
          <button v-else-if="meeting.status==='scheduled' && canManage" @click="start" class="bg-green-600 hover:bg-green-500 text-white text-sm px-4 py-2 rounded-lg font-semibold">▶ Start Meeting</button>
        </div>
      </div>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6 mb-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-2">📋 Agenda</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ meeting.agenda || 'No agenda set.' }}</p>
      </div>

      <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-4">
          <p class="text-xs text-gray-400 mb-1">Scheduled</p>
          <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ new Date(meeting.scheduled_at).toLocaleString() }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-4">
          <p class="text-xs text-gray-400 mb-1">Host</p>
          <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ meeting.creator?.full_name }}</p>
        </div>
      </div>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6 mb-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-3">👥 Attendees ({{ meeting.attendees?.length ?? 0 }})</h2>
        <div class="space-y-2">
          <div v-for="a in meeting.attendees" :key="a.id" class="flex justify-between text-sm">
            <span class="text-gray-700 dark:text-gray-300">{{ a.user?.full_name }}</span>
            <span class="text-xs px-2 py-0.5 rounded-full" :class="attendeeBadge(a.status)">{{ a.status }}</span>
          </div>
          <p v-if="!meeting.attendees?.length" class="text-gray-400 text-sm">No attendees invited yet.</p>
        </div>
      </div>

      <div v-if="meeting.minutes?.length" class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-3">📝 Minutes</h2>
        <div v-for="m in meeting.minutes" :key="m.id" class="mb-4 pb-4 border-b dark:border-gray-700 last:border-0">
          <p class="text-xs text-gray-400 mb-1">by {{ m.recorder?.full_name }}</p>
          <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ m.content }}</p>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
<script setup>
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ meeting: Object, canManage: Boolean });
function statusBadge(s) { return { scheduled:'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700 dark:text-yellow-400', live:'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400 animate-pulse', ended:'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }[s] ?? ''; }
function attendeeBadge(s) { return { invited:'bg-gray-100 dark:bg-gray-700 text-gray-500', attended:'bg-green-100 dark:bg-green-900/40 text-green-600', declined:'bg-red-100 dark:bg-red-900/40 text-red-600' }[s] ?? ''; }
function start() { router.post(`/meetings/${props.meeting.id}/start`); }
function join()  { router.post(`/meetings/${props.meeting.id}/join`); }
</script>
