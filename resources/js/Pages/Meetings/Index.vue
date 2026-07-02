<template>
  <AppLayout title="Board Meetings">
    <div class="max-w-5xl mx-auto px-4 py-8">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">🎙️ Board Meetings</h1>
          <p class="text-gray-500 text-sm mt-1">Schedule and join virtual board meetings</p>
        </div>
        <Link v-if="canCreate" :href="route('meetings.create')"
          class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
          + Schedule Meeting
        </Link>
      </div>

      <!-- Meeting cards -->
      <div class="space-y-3">
        <div v-if="meetings.data.length === 0" class="text-center py-16 text-gray-400">
          <p class="text-5xl mb-4">📅</p>
          <p>No meetings scheduled.</p>
        </div>

        <div v-for="m in meetings.data" :key="m.id"
          class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-5 flex items-center gap-4 shadow-sm hover:shadow-md transition">

          <!-- Status dot -->
          <div class="flex-shrink-0">
            <div class="w-3 h-3 rounded-full" :class="statusDot(m.status)"></div>
          </div>

          <!-- Info -->
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="font-semibold text-gray-900 dark:text-white truncate">{{ m.title }}</h3>
              <span class="text-xs px-2 py-0.5 rounded-full" :class="statusBadge(m.status)">
                {{ m.status }}
              </span>
              <span v-if="m.is_global" class="text-xs px-2 py-0.5 rounded-full bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300">
                Global
              </span>
            </div>
            <div class="text-sm text-gray-500 mt-1">
              📅 {{ formatDate(m.scheduled_at) }} &nbsp;·&nbsp;
              👤 {{ m.creator?.full_name ?? m.creator?.name }} &nbsp;·&nbsp;
              <span v-if="m.department">🏛 {{ m.department.name }}</span>
              <span v-else>All Departments</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex gap-2 flex-shrink-0">
            <Link :href="route('meetings.show', m.id)"
              class="text-xs text-gray-500 dark:text-gray-400 hover:text-blue-500 px-3 py-1.5 border dark:border-gray-600 rounded-lg transition">
              View
            </Link>
            <button v-if="m.status === 'live'" @click="joinMeeting(m)"
              class="text-xs bg-red-600 hover:bg-red-500 text-white px-3 py-1.5 rounded-lg font-semibold transition animate-pulse">
              🔴 Join Live
            </button>
            <button v-else-if="m.status === 'scheduled' && isHost(m)" @click="startMeeting(m)"
              class="text-xs bg-green-600 hover:bg-green-500 text-white px-3 py-1.5 rounded-lg font-semibold transition">
              ▶ Start
            </button>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="meetings.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in meetings.last_page" :key="p" :href="`/meetings?page=${p}`"
          class="px-3 py-1.5 rounded text-sm"
          :class="p === meetings.current_page ? 'bg-blue-600 text-white' : 'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">
          {{ p }}
        </Link>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { route } from 'ziggy-js';

const props = defineProps({
  meetings:  Object,
  canCreate: Boolean,
});

function statusDot(s)   { return { scheduled:'bg-gray-400', live:'bg-red-500 animate-pulse', ended:'bg-gray-300', cancelled:'bg-red-300' }[s] ?? 'bg-gray-400'; }
function statusBadge(s) { return { scheduled:'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400', live:'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400', ended:'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }[s] ?? ''; }
function isHost(m)      { return window.__sidms_is_super || m.created_by === window.__sidms_user_id; }
function formatDate(d)  { return new Date(d).toLocaleString([], { weekday:'short', day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }); }

function startMeeting(m) {
  router.post(route('meetings.start', m.id));
}
function joinMeeting(m) {
  router.post(route('meetings.join', m.id));
}
</script>
