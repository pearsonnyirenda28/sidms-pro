<template>
  <AppLayout :title="document.original_filename">
    <!-- CIA-C: Print prevention overlay -->
    <div id="print-block" class="hidden fixed inset-0 bg-white z-[99999] items-center justify-center flex-col gap-4"
      style="display:none">
      <p class="text-4xl">🚫</p>
      <p class="text-xl font-bold text-gray-800">Printing is not permitted</p>
      <p class="text-gray-500 text-sm">This document is classified and print-protected.</p>
    </div>

    <div class="max-w-5xl mx-auto px-4 py-6 no-print relative"
      :class="printProtected ? 'print-blocked' : 'print-allowed-watermarked'">

      <!-- Deterrent watermark: always visible on screen, and also survives
           into print when this document's print_protected flag is off. -->
      <DocumentWatermark
        :org-name="orgName"
        :user-name="viewer.name"
        :user-email="viewer.email"
        :classification="document.is_public ? 'INTERNAL' : 'CONFIDENTIAL'"
      />
      <!-- Header -->
      <div class="flex items-start justify-between gap-4 mb-6">
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 mb-1">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white truncate">
              {{ document.original_filename }}
            </h1>
            <!-- CIA-I: tamper alert -->
            <span v-if="document.is_tampered"
              class="flex-shrink-0 bg-red-600 text-white text-xs px-2 py-0.5 rounded-full font-bold animate-pulse">
              ⚠️ INTEGRITY ALERT
            </span>
          </div>
          <div class="flex flex-wrap gap-2 text-xs text-gray-500">
            <span>v{{ document.version }}</span>
            <span>·</span>
            <span>{{ formatBytes(document.file_size) }}</span>
            <span>·</span>
            <span>{{ document.department?.name }}</span>
            <span>·</span>
            <span>by {{ document.uploaded_by?.full_name }}</span>
            <span>·</span>
            <span>{{ formatDate(document.created_at) }}</span>
          </div>
        </div>

        <!-- Action buttons (never printed, even when printing is allowed) -->
        <div class="flex gap-2 flex-shrink-0 print:hidden">
          <!-- CIA-C: Privacy toggle -->
          <button v-if="canTogglePublic" @click="togglePrivacy"
            :class="document.is_public ? 'bg-green-700 hover:bg-green-600' : 'bg-gray-700 hover:bg-gray-600'"
            class="text-white text-xs px-3 py-1.5 rounded-lg transition flex items-center gap-1">
            {{ document.is_public ? '🌐 Public' : '🔒 Private' }}
          </button>

          <!-- Download via signed URL -->
          <button @click="requestDownload"
            class="bg-blue-700 hover:bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg transition">
            ⬇ Download
          </button>

          <!-- Alert button -->
          <button @click="showAlertModal = true"
            class="bg-yellow-700 hover:bg-yellow-600 text-white text-xs px-3 py-1.5 rounded-lg transition">
            🚨 Alert
          </button>
        </div>
      </div>

      <!-- CIA-I: Integrity badge -->
      <div v-if="!document.is_tampered && document.file_hash"
        class="mb-4 flex items-center gap-2 text-xs text-green-600 dark:text-green-400">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        File integrity verified (SHA-256 · v{{ document.version }} · {{ document.edit_count }} edit{{ document.edit_count!==1?'s':'' }})
      </div>

      <!-- Tabs (UI chrome only — never printed) -->
      <div class="flex gap-0 border-b border-gray-200 dark:border-gray-700 mb-6 print:hidden">
        <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
          class="px-4 py-2 text-sm font-medium border-b-2 transition"
          :class="activeTab===tab.id
            ? 'border-blue-500 text-blue-600 dark:text-blue-400'
            : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'">
          {{ tab.label }}
        </button>
      </div>

      <!-- Tab: Extracted Text -->
      <div v-if="activeTab === 'text'">
        <div v-if="document.ocr_status === 'completed' && document.extracted_text"
          class="bg-gray-50 dark:bg-gray-900 border dark:border-gray-700 rounded-xl p-5 text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed max-h-[60vh] overflow-y-auto select-none">
          {{ document.extracted_text }}
        </div>
        <div v-else-if="document.ocr_status === 'pending' || document.ocr_status === 'processing'"
          class="text-center py-12 text-gray-400">
          <div class="w-8 h-8 border-2 border-blue-500 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
          <p>OCR {{ document.ocr_status }}…</p>
        </div>
        <div v-else class="text-center py-12 text-gray-400">
          <p class="text-3xl mb-2">📄</p>
          <p>No text extracted yet.</p>
          <button @click="reprocess" class="mt-3 text-sm text-blue-500 hover:underline">Re-process →</button>
        </div>
      </div>

      <!-- Tab: AI Summary -->
      <div v-if="activeTab === 'summary'">
        <div v-if="document.ai_summary"
          class="bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-xl p-5 text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
          {{ document.ai_summary }}
        </div>
        <p v-else class="text-gray-400 text-sm py-8 text-center">No summary available.</p>
      </div>

      <!-- Tab: Entities -->
      <div v-if="activeTab === 'entities'">
        <div v-if="document.entities?.length" class="overflow-x-auto">
          <table class="w-full text-sm border-collapse">
            <thead>
              <tr class="bg-gray-100 dark:bg-gray-700">
                <th class="px-4 py-2 text-left text-gray-600 dark:text-gray-300 font-medium">Type</th>
                <th class="px-4 py-2 text-left text-gray-600 dark:text-gray-300 font-medium">Value</th>
                <th class="px-4 py-2 text-right text-gray-600 dark:text-gray-300 font-medium">Confidence</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
              <tr v-for="e in document.entities" :key="e.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                <td class="px-4 py-2">
                  <span class="px-2 py-0.5 rounded text-xs bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 font-medium">
                    {{ e.entity_type.replace('_',' ') }}
                  </span>
                </td>
                <td class="px-4 py-2 font-mono text-gray-800 dark:text-gray-200">{{ e.entity_value }}</td>
                <td class="px-4 py-2 text-right">
                  <span class="text-xs" :class="e.confidence >= 0.85 ? 'text-green-600' : 'text-yellow-600'">
                    {{ Math.round(e.confidence * 100) }}%
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="text-gray-400 text-sm py-8 text-center">No entities extracted.</p>
      </div>

      <!-- Tab: Edit History (CIA-I) -->
      <div v-if="activeTab === 'history'">
        <p class="text-xs text-gray-500 mb-3">Immutable audit log — all edits recorded with SHA-256 hash verification.</p>
        <div class="space-y-2 text-sm">
          <p class="text-gray-400 text-center py-8">Edit history available via admin audit logs.</p>
        </div>
      </div>

      <CopyrightFooter :org-name="orgName" :document-id="document.id" />
    </div>

    <!-- Alert Modal -->
    <Teleport to="body">
      <div v-if="showAlertModal" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 w-full max-w-md mx-4 shadow-2xl">
          <h2 class="text-lg font-bold mb-3 text-gray-900 dark:text-white">🚨 Alert Department</h2>
          <p class="text-sm text-gray-500 mb-4">This will immediately notify all department members and super users.</p>
          <textarea v-model="alertReason" rows="3" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-yellow-500"
            placeholder="Reason for alert…"></textarea>
          <div class="flex gap-3 mt-4">
            <button @click="sendAlert" :disabled="!alertReason.trim()"
              class="flex-1 bg-yellow-600 hover:bg-yellow-500 disabled:opacity-50 text-white py-2 rounded-lg font-semibold text-sm">
              📢 Send Alert
            </button>
            <button @click="showAlertModal = false"
              class="flex-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 py-2 rounded-lg text-sm">
              Cancel
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import DocumentWatermark from '@/Components/DocumentWatermark.vue';
import CopyrightFooter from '@/Components/CopyrightFooter.vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
  document:        Object,
  printProtected:  Boolean,
  canEdit:         Boolean,
  canTogglePublic: Boolean,
  viewer:          { type: Object, default: () => ({ name: 'Unknown User', email: '' }) },
  orgName:         { type: String, default: 'SIDMS-PRO' },
});

const activeTab     = ref('text');
const showAlertModal = ref(false);
const alertReason   = ref('');
const tabs = [
  { id:'text',    label:'Extracted Text' },
  { id:'summary', label:'AI Summary' },
  { id:'entities',label:'Entities' },
  { id:'history', label:'Edit History' },
];

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
const formatDate  = d => d ? new Date(d).toLocaleString() : '—';
const formatBytes = b => !b ? '—' : b < 1048576 ? `${(b/1024).toFixed(1)} KB` : `${(b/1048576).toFixed(1)} MB`;

// ── CIA-C: Print prevention ────────────────────────────────────────────────
function blockPrint(e) {
  if (props.printProtected) {
    e.preventDefault();
    e.stopPropagation();
    document.getElementById('print-block').style.display = 'flex';
    setTimeout(() => document.getElementById('print-block').style.display = 'none', 3000);
    return false;
  }
}

onMounted(() => {
  if (props.printProtected) {
    window.addEventListener('beforeprint', blockPrint);
    // Block Ctrl+P / Cmd+P
    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault(); blockPrint(e);
      }
    });
    // Override window.print
    window.print = () => { blockPrint(new Event('print')); };
  }
});
onUnmounted(() => { window.removeEventListener('beforeprint', blockPrint); });

async function requestDownload() {
  const r = await fetch(`/ocr/${props.document.id}/signed-url`, {
    headers: { 'X-Requested-With':'XMLHttpRequest' }
  });
  const d = await r.json();
  window.location.href = d.url;
}

async function togglePrivacy() {
  await fetch(`/ocr/${props.document.id}/toggle-privacy`, {
    method:'POST', headers:{'X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'}
  });
  router.reload({ only: ['document'] });
}

async function sendAlert() {
  if (!alertReason.value.trim()) return;
  await fetch(`/ocr/${props.document.id}/alert`, {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'},
    body: JSON.stringify({ reason: alertReason.value }),
  });
  showAlertModal.value = false;
  alertReason.value = '';
}

async function reprocess() {
  await fetch(`/ocr/${props.document.id}/reprocess`, {
    method:'POST', headers:{'X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'}
  });
  router.reload({ only:['document'] });
}
</script>

<style>
/*
 * CIA-C print handling — two modes, chosen at runtime via the
 * .print-blocked / .print-allowed-watermarked class on the page root
 * (driven by the printProtected prop, which reflects the document's
 * print_protected column):
 *
 * 1. print-blocked (default): printing is fully suppressed. This is
 *    the belt-and-braces CSS layer behind the JS beforeprint/Ctrl+P
 *    intercept in the script below.
 *
 * 2. print-allowed-watermarked: a super user has explicitly allowed
 *    printing for this document. UI chrome (buttons, tab nav — marked
 *    with Tailwind's `print:hidden` in the template) is hidden, but
 *    the document content prints WITH the identity watermark and
 *    copyright footer still visible, so a paper copy stays traceable
 *    to whoever printed it.
 */
@media print {
  .print-blocked * {
    display: none !important;
  }
  .print-blocked::after {
    content: 'Printing is not permitted for this document.';
    display: block !important;
    font-size: 24px;
    text-align: center;
    padding-top: 40vh;
  }
}
.no-print { /* print behaviour controlled above, see print-blocked / print-allowed-watermarked */ }
</style>
