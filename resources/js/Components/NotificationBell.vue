<template>
  <div class="relative" ref="bellRef">

    <!-- Bell icon + badge -->
    <button @click="toggle" class="relative p-2 text-gray-400 hover:text-white transition-colors focus:outline-none">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" :class="{'animate-bounce text-yellow-400': hasNew}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
      </svg>
      <span v-if="unreadCount > 0"
        class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center font-bold">
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <!-- Dropdown panel -->
    <Transition enter-active-class="transition ease-out duration-150" enter-from-class="opacity-0 scale-95" enter-to-class="opacity-100 scale-100"
                leave-active-class="transition ease-in duration-100"  leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
      <div v-if="open"
        class="absolute right-0 mt-2 w-96 bg-gray-900 border border-gray-700 rounded-xl shadow-2xl z-50 overflow-hidden">

        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700">
          <h3 class="text-sm font-semibold text-white">Notifications</h3>
          <button v-if="unreadCount > 0" @click="markAllRead" class="text-xs text-blue-400 hover:text-blue-300">Mark all read</button>
        </div>

        <!-- List -->
        <div class="max-h-96 overflow-y-auto divide-y divide-gray-800">
          <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-gray-500 text-sm">
            No notifications
          </div>
          <div v-for="n in notifications" :key="n.id"
            class="flex gap-3 px-4 py-3 hover:bg-gray-800 cursor-pointer transition-colors"
            :class="{ 'bg-gray-800/50': !n.is_read }"
            @click="handleClick(n)">
            <!-- Icon -->
            <div class="flex-shrink-0 mt-0.5">
              <span class="text-lg" :class="severityClass(n.severity)">
                {{ severityIcon(n.severity) }}
              </span>
            </div>
            <!-- Content -->
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-white truncate">{{ n.title }}</p>
              <p v-if="n.body" class="text-xs text-gray-400 mt-0.5 line-clamp-2">{{ n.body }}</p>
              <p class="text-xs text-gray-600 mt-1">{{ formatTime(n.timestamp || n.created_at) }}</p>
            </div>
            <!-- Unread dot -->
            <div v-if="!n.is_read" class="flex-shrink-0 mt-2">
              <div class="w-2 h-2 rounded-full bg-blue-400"></div>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-gray-700 px-4 py-2">
          <a :href="route('notifications.index')" class="text-xs text-blue-400 hover:text-blue-300">
            View all notifications →
          </a>
        </div>
      </div>
    </Transition>

    <!-- Toast container (live, anchored to page) -->
    <Teleport to="body">
      <div class="fixed top-4 right-4 z-[9999] space-y-2 pointer-events-none" style="min-width:320px">
        <TransitionGroup name="toast">
          <div v-for="t in toasts" :key="t.id"
            class="pointer-events-auto flex items-start gap-3 bg-gray-900 border rounded-xl shadow-2xl px-4 py-3"
            :class="toastBorder(t.severity)">
            <span class="text-xl mt-0.5">{{ severityIcon(t.severity) }}</span>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-white">{{ t.title }}</p>
              <p v-if="t.body" class="text-xs text-gray-400 mt-0.5">{{ t.body }}</p>
            </div>
            <button @click="dismissToast(t.id)" class="text-gray-600 hover:text-gray-300 text-xs">✕</button>
          </div>
        </TransitionGroup>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { route } from 'ziggy-js';

const open         = ref(false);
const hasNew       = ref(false);
const unreadCount  = ref(0);
const notifications = ref([]);
const toasts       = ref([]);
const bellRef      = ref(null);
let echoListeners  = [];

const toggle = () => { open.value = !open.value; if (open.value) fetchLive(); };

async function fetchLive() {
  try {
    const r = await fetch('/notifications/live', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const d = await r.json();
    unreadCount.value  = d.unread_count;
    notifications.value = d.recent;
  } catch (e) { /* silent */ }
}

async function markAllRead() {
  await fetch('/notifications/read-all', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
  });
  notifications.value.forEach(n => n.is_read = true);
  unreadCount.value = 0;
}

async function handleClick(n) {
  if (!n.is_read) {
    await fetch(`/notifications/${n.id}/read`, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
    });
    n.is_read = true;
    if (unreadCount.value > 0) unreadCount.value--;
  }
  open.value = false;
  if (n.url) window.location.href = n.url;
}

function addToast(notification) {
  const id = Date.now();
  toasts.value.unshift({ ...notification, id });
  hasNew.value = true;
  setTimeout(() => dismissToast(id), 6000);
}

function dismissToast(id) {
  toasts.value = toasts.value.filter(t => t.id !== id);
}

function severityIcon(s) {
  return { danger: '🚨', warning: '⚠️', success: '✅', info: '🔔' }[s] ?? '🔔';
}
function severityClass(s) {
  return { danger: 'text-red-400', warning: 'text-yellow-400', success: 'text-green-400', info: 'text-blue-400' }[s] ?? '';
}
function toastBorder(s) {
  return { danger: 'border-red-600', warning: 'border-yellow-600', success: 'border-green-600', info: 'border-blue-600' }[s] ?? 'border-gray-700';
}
function formatTime(ts) {
  if (!ts) return '';
  const d = new Date(ts);
  const diff = Math.floor((Date.now() - d.getTime()) / 1000);
  if (diff < 60)   return 'just now';
  if (diff < 3600) return `${Math.floor(diff/60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
  return d.toLocaleDateString();
}

// Close on outside click
function handleOutside(e) { if (bellRef.value && !bellRef.value.contains(e.target)) open.value = false; }

onMounted(() => {
  fetchLive();
  document.addEventListener('click', handleOutside);

  // Subscribe to WebSocket channels
  if (window.Echo && window.__sidms_user_id) {
    // Personal notification channel
    const userChannel = window.Echo.private(`user.${window.__sidms_user_id}`);
    userChannel.listen('.notification.new', (data) => {
      notifications.value.unshift({ ...data, is_read: false });
      unreadCount.value++;
      addToast(data);
    });
    echoListeners.push(userChannel);

    // Department document changes
    if (window.__sidms_dept_id) {
      const deptChannel = window.Echo.private(`department.${window.__sidms_dept_id}`);
      deptChannel.listen('.document.modified', (data) => {
        addToast({ title: `📄 ${data.document_name}`, body: data.description, severity: data.severity });
      });
      deptChannel.listen('.meeting.started', (data) => {
        addToast({ title: `🔴 Meeting Live: ${data.title}`, body: 'Click to join', severity: 'info', url: `/meetings/${data.meeting_id}/room` });
      });
      echoListeners.push(deptChannel);
    }

    // Super user global channel
    if (window.__sidms_is_super) {
      const superChannel = window.Echo.private('super.global');
      superChannel.listen('.document.modified', (data) => {
        addToast({ title: `[SUPER] ${data.document_name}`, body: data.description, severity: data.severity });
      });
      echoListeners.push(superChannel);
    }
  }
});

onUnmounted(() => {
  document.removeEventListener('click', handleOutside);
  echoListeners.forEach(ch => ch.stopListening('.notification.new').stopListening('.document.modified'));
});
</script>

<style scoped>
.toast-enter-active   { transition: all .3s ease; }
.toast-leave-active   { transition: all .25s ease; }
.toast-enter-from     { opacity:0; transform:translateY(-12px) scale(.95); }
.toast-leave-to       { opacity:0; transform:translateX(100%); }
</style>
