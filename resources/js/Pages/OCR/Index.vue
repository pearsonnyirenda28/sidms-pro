<template>
  <AppLayout title="Document Intelligence">
    <div class="max-w-6xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">📄 Document Intelligence</h1>
          <p class="text-gray-500 text-sm mt-1">OCR-processed documents — private by default, every change is broadcast.</p>
        </div>
        <button @click="showUpload = true"
          class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
          ⬆ Upload Document
        </button>
      </div>

      <!-- Filters -->
      <form @submit.prevent="search" class="flex flex-wrap gap-3 mb-6 bg-white dark:bg-gray-800 border dark:border-gray-700 p-4 rounded-xl">
        <input v-model="filters.search" type="text" placeholder="Search extracted text…"
          class="flex-1 min-w-48 border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
        <select v-model="filters.status" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="processing">Processing</option>
          <option value="completed">Completed</option>
          <option value="failed">Failed</option>
        </select>
        <button type="submit" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">Filter</button>
      </form>

      <!-- Table -->
      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400">
              <th class="px-4 py-3 text-left">Filename</th>
              <th class="px-4 py-3 text-left">Type</th>
              <th class="px-4 py-3 text-left">Visibility</th>
              <th class="px-4 py-3 text-left">OCR Status</th>
              <th class="px-4 py-3 text-left">Uploaded By</th>
              <th class="px-4 py-3 text-right">Date</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
            <tr v-for="doc in documents.data" :key="doc.id"
              class="hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer"
              @click="router.visit(`/ocr/${doc.id}`)">
              <td class="px-4 py-3">
                <span class="text-blue-600 dark:text-blue-400 font-medium">{{ doc.original_filename }}</span>
                <span v-if="doc.is_tampered" class="ml-2 text-xs bg-red-600 text-white px-1.5 py-0.5 rounded">⚠ TAMPERED</span>
              </td>
              <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ doc.document_type }}</td>
              <td class="px-4 py-3">
                <span class="text-xs px-2 py-0.5 rounded-full" :class="doc.is_public ? 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400'">
                  {{ doc.is_public ? '🌐 Public' : '🔒 Private' }}
                </span>
              </td>
              <td class="px-4 py-3">
                <span class="text-xs px-2 py-0.5 rounded-full" :class="statusClass(doc.ocr_status)">{{ doc.ocr_status }}</span>
              </td>
              <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ doc.uploaded_by?.full_name }}</td>
              <td class="px-4 py-3 text-right text-gray-400 text-xs">{{ new Date(doc.created_at).toLocaleDateString() }}</td>
            </tr>
            <tr v-if="!documents.data.length"><td colspan="6" class="px-4 py-12 text-center text-gray-400">No documents found.</td></tr>
          </tbody>
        </table>
      </div>

      <div v-if="documents.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in documents.last_page" :key="p" :href="`/ocr?page=${p}`"
          class="px-3 py-1.5 rounded text-sm" :class="p===documents.current_page?'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">{{ p }}</Link>
      </div>
    </div>

    <!-- Upload modal -->
    <Teleport to="body">
      <div v-if="showUpload" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 w-full max-w-md mx-4">
          <h2 class="text-lg font-bold mb-4 text-gray-900 dark:text-white">⬆ Upload Document</h2>
          <form @submit.prevent="upload" class="space-y-4">
            <input type="file" @change="e => file = e.target.files[0]" accept=".pdf,.png,.jpg,.jpeg,.tiff,.bmp"
              class="w-full text-sm dark:text-gray-300" required />
            <select v-model="uploadForm.document_type" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
              <option value="invoice">Invoice</option><option value="receipt">Receipt</option><option value="letter">Letter</option>
              <option value="contract">Contract</option><option value="form">Form</option><option value="report">Report</option>
              <option value="id">ID</option><option value="resolution">Resolution</option><option value="application">Application</option>
              <option value="other">Other</option>
            </select>
            <select v-model="uploadForm.department_id" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" required>
              <option value="" disabled>Select department…</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
            </select>
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
              <input type="checkbox" v-model="uploadForm.is_public" class="rounded text-blue-600" />
              Make public immediately (default: private)
            </label>
            <div class="flex gap-3 pt-2">
              <button type="submit" :disabled="uploading" class="flex-1 bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white py-2 rounded-lg text-sm font-semibold">
                {{ uploading ? 'Uploading…' : 'Upload & Process' }}
              </button>
              <button type="button" @click="showUpload=false" class="flex-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 py-2 rounded-lg text-sm">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ documents: Object, departments: Array, filters: Object });

const showUpload = ref(false);
const uploading  = ref(false);
const file        = ref(null);
const filters     = reactive({ search: props.filters?.search ?? '', status: props.filters?.status ?? '' });
const uploadForm   = reactive({ document_type: 'other', department_id: '', is_public: false });

function statusClass(s) {
  return {
    pending:'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700 dark:text-yellow-400',
    processing:'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-400',
    completed:'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400',
    failed:'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400',
  }[s] ?? '';
}

function search() {
  router.get('/ocr', { ...filters }, { preserveState: true });
}

async function upload() {
  if (!file.value) return;
  uploading.value = true;
  const fd = new FormData();
  fd.append('file', file.value);
  fd.append('document_type', uploadForm.document_type);
  fd.append('department_id', uploadForm.department_id);
  fd.append('is_public', uploadForm.is_public ? '1' : '0');
  try {
    await fetch('/ocr/upload', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content, 'X-Requested-With':'XMLHttpRequest' },
      body: fd,
    });
    showUpload.value = false;
    router.reload();
  } finally { uploading.value = false; }
}
</script>
