<template>
  <AppLayout title="Notifications">
    <div class="max-w-3xl mx-auto px-4 py-8">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">🔔 Notifications</h1>
          <p class="text-gray-500 text-sm mt-1">{{ unreadCount }} unread</p>
        </div>
        <button v-if="unreadCount > 0" @click="markAllRead"
          class="text-sm bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg transition">
          ✓ Mark all read
        </button>
      </div>

      <div class="space-y-2">
        <div v-if="!notifications.data.length" class="text-center py-16 text-gray-400">
          <p class="text-5xl mb-3">🔕</p><p>No notifications yet.</p>
        </div>

        <div v-for="n in notifications.data" :key="n.id"
          class="flex gap-4 p-4 rounded-xl border transition cursor-pointer"
          :class="n.is_read
            ? 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-750'
            : 'bg-blue-50 dark:bg-blue-950/30 border-blue-200 dark:border-blue-800'"
          @click="handleClick(n)">

          <span class="text-2xl flex-shrink-0 mt-0.5">{{ severityIcon(n.severity) }}</span>

          <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between gap-2">
              <p class="font-medium text-gray-900 dark:text-white text-sm">{{ n.title }}</p>
              <span class="text-xs text-gray-400 flex-shrink-0">{{ formatTime(n.created_at) }}</span>
            </div>
            <p v-if="n.body" class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ n.body }}</p>
            <p v-if="n.triggered_by" class="text-xs text-gray-400 mt-1">
              from {{ n.triggered_by.full_name ?? n.triggered_by.name }}
            </p>
          </div>

          <div class="flex flex-col gap-1 flex-shrink-0">
            <div v-if="!n.is_read" class="w-2 h-2 rounded-full bg-blue-500 mt-2"></div>
            <button @click.stop="deleteNotification(n)"
              class="text-gray-300 dark:text-gray-600 hover:text-red-500 text-xs mt-auto">✕</button>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="notifications.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in notifications.last_page" :key="p" :href="`/notifications?page=${p}`"
          class="px-3 py-1.5 rounded text-sm"
          :class="p===notifications.current_page ? 'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">
          {{ p }}
        </Link>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ notifications: Object, unreadCount: Number });
const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

const severityIcon = s => ({ danger:'🚨', warning:'⚠️', success:'✅', info:'🔔' }[s] ?? '🔔');
const formatTime = ts => {
  if (!ts) return '';
  const d = new Date(ts), diff = Math.floor((Date.now()-d.getTime())/1000);
  if (diff < 60) return 'just now';
  if (diff < 3600) return `${Math.floor(diff/60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
  return d.toLocaleDateString();
};

async function handleClick(n) {
  if (!n.is_read) {
    n.is_read = true;
    await fetch(`/notifications/${n.id}/read`, {
      method:'POST', headers:{'X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'}
    });
  }
  if (n.url) window.location.href = n.url;
}

async function markAllRead() {
  await fetch('/notifications/read-all', {
    method:'POST', headers:{'X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'}
  });
  props.notifications.data.forEach(n => n.is_read = true);
  router.reload({ only: ['unreadCount'] });
}

async function deleteNotification(n) {
  await fetch(`/notifications/${n.id}`, {
    method:'DELETE', headers:{'X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'}
  });
  router.reload({ only: ['notifications'] });
}
</script>
