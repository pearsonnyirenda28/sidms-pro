<template>
  <div class="fixed inset-0 bg-gray-950 flex flex-col" style="user-select:none">

    <!-- Top bar -->
    <div class="flex items-center justify-between px-4 py-2 bg-gray-900 border-b border-gray-800 z-10">
      <div class="flex items-center gap-3">
        <div class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></div>
        <span class="text-white font-semibold text-sm">{{ meeting.title }}</span>
        <span class="text-gray-500 text-xs">{{ meeting.meeting_code }}</span>
      </div>
      <div class="flex items-center gap-2">
        <span class="text-gray-400 text-xs">{{ attendeeCount }} attendee{{ attendeeCount !== 1 ? 's' : '' }}</span>
        <button v-if="canManage" @click="endMeeting"
          class="bg-red-700 hover:bg-red-600 text-white text-xs px-3 py-1.5 rounded-lg font-semibold transition">
          ⏹ End Meeting
        </button>
        <button @click="leaveMeeting"
          class="bg-gray-700 hover:bg-gray-600 text-white text-xs px-3 py-1.5 rounded-lg transition">
          Leave
        </button>
      </div>
    </div>

    <!-- Jitsi iFrame container -->
    <div class="flex-1 relative">
      <div id="jitsi-container" class="w-full h-full"></div>
      <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-gray-950">
        <div class="text-center">
          <div class="w-12 h-12 border-4 border-blue-500 border-t-transparent rounded-full animate-spin mx-auto mb-4"></div>
          <p class="text-gray-400 text-sm">Connecting to meeting room…</p>
        </div>
      </div>
    </div>

    <!-- Minutes sidebar toggle -->
    <div v-if="showMinutes" class="absolute top-14 right-0 w-80 h-full bg-gray-900 border-l border-gray-800 p-4 overflow-y-auto z-20">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-white font-semibold text-sm">📝 Meeting Minutes</h3>
        <button @click="showMinutes=false" class="text-gray-500 hover:text-white">✕</button>
      </div>
      <textarea v-model="minutesContent" rows="12"
        class="w-full bg-gray-800 border border-gray-700 rounded-lg p-3 text-sm text-gray-200 resize-none focus:outline-none focus:border-blue-500"
        placeholder="Type meeting minutes here…"></textarea>
      <div class="mt-2 space-y-2">
        <p class="text-xs text-gray-500 font-medium">Action Items (one per line)</p>
        <textarea v-model="actionItemsText" rows="4"
          class="w-full bg-gray-800 border border-gray-700 rounded-lg p-2 text-xs text-gray-300 resize-none focus:outline-none focus:border-blue-500"
          placeholder="• Review budget proposal&#10;• Send report by Friday"></textarea>
      </div>
      <button @click="saveMinutes"
        class="mt-3 w-full bg-blue-600 hover:bg-blue-500 text-white text-sm py-2 rounded-lg font-semibold transition">
        💾 Save Minutes
      </button>
      <p v-if="minutesSaved" class="text-green-400 text-xs text-center mt-2">✅ Minutes saved</p>
    </div>

    <!-- Bottom toolbar -->
    <div class="flex items-center justify-center gap-3 py-2 bg-gray-900 border-t border-gray-800">
      <button @click="showMinutes = !showMinutes"
        :class="showMinutes ? 'bg-blue-700' : 'bg-gray-700 hover:bg-gray-600'"
        class="text-white text-xs px-3 py-1.5 rounded-lg transition">
        📝 Minutes
      </button>
      <span class="text-gray-600 text-xs">Meeting started {{ meeting.started_at ? formatTime(meeting.started_at) : 'now' }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  meeting:     { type: Object, required: true },
  jitsiServer: { type: String, default: 'https://meet.jit.si' },
  userName:    { type: String, default: 'User' },
  userEmail:   { type: String, default: '' },
  canManage:   { type: Boolean, default: false },
});

const loading        = ref(true);
const showMinutes    = ref(false);
const minutesContent = ref('');
const actionItemsText = ref('');
const minutesSaved   = ref(false);
const attendeeCount  = ref(1);
let   jitsiApi       = null;

const canManage = computed(() => props.canManage || props.meeting.created_by === window.__sidms_user_id);

function formatTime(ts) {
  if (!ts) return 'just now';
  return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

async function saveMinutes() {
  const items = actionItemsText.value.split('\n').filter(Boolean).map(s => s.replace(/^[•\-\*]\s*/, ''));
  await fetch(`/meetings/${props.meeting.id}/minutes`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
    },
    body: JSON.stringify({ content: minutesContent.value, action_items: items }),
  });
  minutesSaved.value = true;
  setTimeout(() => minutesSaved.value = false, 3000);
}

async function endMeeting() {
  if (!confirm('End this meeting for everyone?')) return;
  await fetch(`/meetings/${props.meeting.id}/end`, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
  });
  jitsiApi?.executeCommand('hangup');
  router.visit('/meetings');
}

function leaveMeeting() {
  jitsiApi?.executeCommand('hangup');
  router.visit('/meetings');
}

onMounted(() => {
  // Prevent printing in meeting room
  window.onbeforeprint = () => { window.print = () => {}; return false; };

  // Load Jitsi External API script dynamically
  const script = document.createElement('script');
  script.src   = `${props.jitsiServer}/external_api.js`;
  script.async = true;
  script.onload = () => initJitsi();
  script.onerror = () => { loading.value = false; alert('Failed to load Jitsi. Check your internet connection.'); };
  document.head.appendChild(script);
});

function initJitsi() {
  const domain = props.jitsiServer.replace('https://', '').replace('http://', '');
  jitsiApi = new window.JitsiMeetExternalAPI(domain, {
    roomName:  props.meeting.meeting_code,
    parentNode: document.getElementById('jitsi-container'),
    width:      '100%',
    height:     '100%',
    userInfo:   { displayName: props.userName, email: props.userEmail },
    configOverwrite: {
      startWithAudioMuted: false,
      startWithVideoMuted: false,
      disableDeepLinking:  true,
      toolbarButtons: [
        'microphone','camera','desktop','participants-pane','chat',
        'raisehand','tileview','fullscreen','hangup',
      ],
    },
    interfaceConfigOverwrite: {
      SHOW_JITSI_WATERMARK:     false,
      SHOW_WATERMARK_FOR_GUESTS: false,
      TOOLBAR_ALWAYS_VISIBLE:   false,
      DISABLE_VIDEO_BACKGROUND:  false,
      PRINT_ENABLED:             false,  // disable Jitsi's own print
    },
  });

  jitsiApi.addListener('videoConferenceJoined', () => { loading.value = false; });
  jitsiApi.addListener('participantJoined',     () => attendeeCount.value++);
  jitsiApi.addListener('participantLeft',       () => attendeeCount.value = Math.max(1, attendeeCount.value - 1));
  jitsiApi.addListener('videoConferenceLeft',   () => router.visit('/meetings'));
}

onUnmounted(() => {
  jitsiApi?.dispose();
});
</script>
