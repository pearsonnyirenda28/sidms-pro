<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <!-- Back to Dashboard -->
            <div class="mb-6 px-4 sm:px-0">
                <Link href="/dashboard" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Dashboard
                </Link>
            </div>

            <!-- Header -->
            <div class="flex justify-between items-center mb-6 px-4 sm:px-0">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">My Files</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Secure intelligent document management system</p>
                </div>
                <Link href="/files/upload" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Upload File
                </Link>
            </div>

            <!-- Flash messages -->
            <div v-if="$page.props.flash && $page.props.flash.success" class="mb-4 p-3 bg-green-100 text-green-700 rounded-md">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash && $page.props.flash.error" class="mb-4 p-3 bg-red-100 text-red-700 rounded-md">
                {{ $page.props.flash.error }}
            </div>

            <!-- Search & Filter -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-4 mb-6">
                <div class="flex flex-wrap gap-4">
                    <input v-model="filters.search" @input="applyFilters" type="text" placeholder="Search files..."
                           class="flex-1 px-4 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600">
                    <select v-model="filters.category" @change="applyFilters" class="px-4 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600">
                        <option value="">All Categories</option>
                        <option value="finance">Finance</option>
                        <option value="technical">Technical</option>
                        <option value="medical">Medical</option>
                        <option value="legal">Legal</option>
                        <option value="personal">Personal</option>
                    </select>
                    <button @click="resetFilters" class="px-4 py-2 bg-gray-300 dark:bg-gray-700 rounded-lg">Reset</button>
                </div>
                <!-- Smart Search toggle -->
                <div class="flex items-center gap-4 mt-2">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" v-model="smartSearch" class="rounded border-gray-300">
                        <span class="text-sm">Smart Search (AI)</span>
                    </label>
                </div>
            </div>

            <!-- Files Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">
                                <input type="checkbox" v-model="selectAll" @change="toggleSelectAll">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">File</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">Size</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">Tags</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="file in files.data" :key="file.id">
                            <td class="px-6 py-4">
                                <input type="checkbox" v-model="selectedFiles" :value="file.id">
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ file.original_name }}</div>
                                <div class="text-xs text-gray-500">ID: {{ file.id }}</div>
                            </td>
                            <td class="px-6 py-4">{{ formatSize(file.file_size) }}</td>
                            <td class="px-6 py-4">{{ file.category || 'Uncategorized' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="tag in file.ai_tags" :key="tag" class="px-2 py-0.5 bg-gray-200 dark:bg-gray-700 text-xs rounded">
                                        {{ tag }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 flex flex-wrap gap-3">
                                <button @click="openPreviewModal(file)" class="text-blue-600 hover:text-blue-800">Preview</button>
                                <a :href="`/files/${file.id}/download`" class="text-green-600 hover:text-green-800">Download</a>
                                <button @click="generateAiSummary(file)" class="text-indigo-600 hover:text-indigo-800">AI Summary</button>
                                <button @click="readDocumentAloud(file)" class="text-purple-600 hover:text-purple-800">Read Aloud</button>
                                <button @click="openShareModal(file)" class="text-yellow-600 hover:text-yellow-800">Share</button>
                                <button @click="showVersions(file)" class="text-orange-600 hover:text-orange-800">Versions</button>
                                <button @click="showPublicLinkModal(file)" class="text-teal-600 hover:text-teal-800">Public Link</button>
                                <button @click="deleteFile(file)" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="files.data.length === 0">
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No files found.</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Pagination -->
                <div v-if="files.links && files.links.length > 0" class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            Showing {{ files.from || 0 }} to {{ files.to || 0 }} of {{ files.total || 0 }} results
                        </div>
                        <div class="flex space-x-2">
                            <Link v-for="link in files.links" :key="link.label" :href="link.url || '#'"
                                  class="px-3 py-1 rounded-md text-sm"
                                  :class="link.active ? 'bg-blue-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300'"
                                  v-html="link.label" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bulk Action Bar -->
        <div v-if="selectedFiles.length > 0" class="fixed bottom-4 left-1/2 transform -translate-x-1/2 bg-white dark:bg-gray-800 shadow-lg rounded-lg p-4 flex gap-4 z-50">
            <span>{{ selectedFiles.length }} file(s) selected</span>
            <button @click="bulkDelete" class="text-red-600">Delete</button>
            <button @click="openBulkShareModal" class="text-yellow-600">Share</button>
            <select v-model="bulkCategoryValue" class="border rounded p-1">
                <option value="">Change Category</option>
                <option value="finance">Finance</option>
                <option value="legal">Legal</option>
                <option value="technical">Technical</option>
                <option value="medical">Medical</option>
                <option value="personal">Personal</option>
                <option value="other">Other</option>
            </select>
            <button @click="applyBulkCategory" class="bg-blue-600 text-white px-3 py-1 rounded">Apply</button>
            <button @click="clearSelection" class="text-gray-500">Cancel</button>
        </div>

        <!-- Preview Modal -->
        <div v-if="previewModal.show" class="fixed inset-0 bg-black bg-opacity-60 z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl w-full max-w-6xl h-[90vh] overflow-hidden flex flex-col">
                <div class="flex justify-between items-center p-4 border-b dark:border-gray-700">
                    <div>
                        <h2 class="font-bold text-lg dark:text-white">{{ previewModal.file?.original_name }}</h2>
                        <p class="text-sm text-gray-500">AI Interactive Preview</p>
                    </div>
                    <button @click="closePreviewModal" class="text-gray-500 hover:text-red-600 text-xl">✕</button>
                </div>
                <div class="flex-1 overflow-auto p-4">
                    <div v-if="isLargeFile" class="mb-4 p-3 bg-yellow-100 text-yellow-800 rounded-md">
                        <strong>Note:</strong> This file is larger than 10 MB. Preview may be slow or fail.
                    </div>
                    <iframe v-if="isPdf" :src="previewModal.url" class="w-full h-full rounded-lg"></iframe>
                    <img v-else-if="isImage" :src="previewModal.url" class="max-w-full rounded-lg mx-auto" />
                    <iframe v-else-if="isText" :src="previewModal.url" class="w-full h-full rounded-lg bg-white"></iframe>
                    <div v-else-if="isOfficeDocument" class="text-center py-20">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">Preview not available for this document type.</p>
                        <p class="text-sm text-gray-500 mb-4">You can view it online using Google Docs Viewer.</p>
                        <a :href="googleDocsViewerUrl" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            View in Google Docs
                        </a>
                    </div>
                    <div v-else class="text-center py-20">
                        <p class="text-gray-500 mb-4">Preview not supported for this document type.</p>
                        <a :href="`/files/${previewModal.file.id}/download`" class="text-blue-600">Download Document</a>
                    </div>
                </div>
                <div class="border-t dark:border-gray-700 p-4 bg-gray-50 dark:bg-gray-900">
                    <div class="flex flex-wrap gap-3 mb-4">
                        <button @click="generateAiSummary(previewModal.file)" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Generate AI Summary</button>
                        <button @click="readPreviewAloud" class="px-4 py-2 bg-purple-600 text-white rounded-lg">Read Preview Aloud</button>
                        <button @click="stopReading" class="px-4 py-2 bg-red-600 text-white rounded-lg">Stop Reading</button>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4">
                        <h3 class="font-semibold mb-2 dark:text-white">AI Assistant</h3>
                        <textarea v-model="aiPrompt" rows="2" placeholder="Ask AI about this document..." class="w-full border rounded-lg p-3 dark:bg-gray-700 dark:border-gray-600"></textarea>
                        <button @click="askAi" class="mt-3 px-4 py-2 bg-blue-600 text-white rounded-lg">Ask AI</button>
                        <div v-if="aiResponse" class="mt-4 p-4 bg-gray-100 dark:bg-gray-700 rounded-lg">{{ aiResponse }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Share Modal (single) -->
        <div v-if="shareModal.show" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-white dark:bg-gray-800 rounded-lg max-w-md w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold">Share: {{ shareModal.file?.original_name }}</h3>
                        <button @click="closeShareModal">✕</button>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">User (Email or Username)</label>
                        <input type="text" v-model="shareForm.search" @input="searchUsers" class="w-full border p-2 rounded">
                        <ul v-if="searchResults.length" class="mt-1 border rounded max-h-40 overflow-auto">
                            <li v-for="user in searchResults" :key="user.id" @click="selectUser(user)" class="px-3 py-2 hover:bg-gray-100 cursor-pointer">
                                {{ user.name }} ({{ user.email }})
                            </li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">Permission</label>
                        <select v-model="shareForm.permission" class="w-full border p-2 rounded">
                            <option value="read">Read Only</option>
                            <option value="write">Write (can edit/delete)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">Expires At (optional)</label>
                        <input type="datetime-local" v-model="shareForm.expires_at" class="w-full border p-2 rounded">
                    </div>
                    <button @click="submitShare" class="bg-blue-600 text-white px-4 py-2 rounded w-full">Share</button>
                </div>
            </div>
        </div>

        <!-- Bulk Share Modal -->
        <div v-if="bulkShareModal.show" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-white dark:bg-gray-800 rounded-lg max-w-md w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold">Share {{ selectedFiles.length }} files</h3>
                        <button @click="bulkShareModal.show = false">✕</button>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">User (Email or Username)</label>
                        <input type="text" v-model="bulkShareForm.search" @input="searchBulkUsers" class="w-full border p-2 rounded">
                        <ul v-if="bulkSearchResults.length" class="mt-1 border rounded max-h-40 overflow-auto">
                            <li v-for="user in bulkSearchResults" :key="user.id" @click="selectBulkUser(user)" class="px-3 py-2 hover:bg-gray-100 cursor-pointer">
                                {{ user.name }} ({{ user.email }})
                            </li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">Permission</label>
                        <select v-model="bulkShareForm.permission" class="w-full border p-2 rounded">
                            <option value="read">Read Only</option>
                            <option value="write">Write (can edit/delete)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-medium">Expires At (optional)</label>
                        <input type="datetime-local" v-model="bulkShareForm.expires_at" class="w-full border p-2 rounded">
                    </div>
                    <button @click="submitBulkShare" class="bg-blue-600 text-white px-4 py-2 rounded w-full">Share</button>
                </div>
            </div>
        </div>

        <!-- Versions Modal -->
        <div v-if="versionsModal.show" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-white dark:bg-gray-800 rounded-lg max-w-lg w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold">Versions of {{ versionsModal.file?.original_name }}</h3>
                        <button @click="closeVersionsModal">✕</button>
                    </div>
                    <div v-if="versionsModal.loading">Loading...</div>
                    <div v-else-if="versionsModal.versions.length === 0">No versions found.</div>
                    <table v-else class="min-w-full">
                        <thead>
                            <tr>
                                <th>Version</th>
                                <th>Size</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="v in versionsModal.versions" :key="v.id">
                                <td>v{{ v.version_number }}</td>
                                <td>{{ formatSize(v.file_size) }}</td>
                                <td>{{ formatDate(v.created_at) }}</td>
                                <td><a :href="`/files/${v.id}/download`" class="text-blue-600">Download</a></td>
                            </tr>
                        </tbody>
                    </table>
                    <button @click="closeVersionsModal" class="mt-4 bg-gray-500 text-white px-4 py-2 rounded">Close</button>
                </div>
            </div>
        </div>

        <!-- Public Link Modal -->
        <div v-if="publicLinkModal.show" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-white dark:bg-gray-800 rounded-lg max-w-md w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold">Generate Public Link</h3>
                        <button @click="closePublicLinkModal">✕</button>
                    </div>
                    <div v-if="publicLinkModal.generated">
                        <p class="mb-2">Share this link (expires in {{ publicLinkModal.expiresIn }} days):</p>
                        <input type="text" :value="publicLinkModal.url" readonly class="w-full border p-2 rounded mb-2">
                        <button @click="copyToClipboard(publicLinkModal.url)" class="bg-blue-600 text-white px-3 py-1 rounded">Copy</button>
                        <p class="mt-2 text-sm text-gray-500">Password protected: {{ publicLinkModal.hasPassword ? 'Yes' : 'No' }}</p>
                    </div>
                    <div v-else>
                        <div class="mb-3">
                            <label class="block text-sm font-medium">Expires in (days, 1-30)</label>
                            <input type="number" v-model="publicLinkForm.expires_in_days" min="1" max="30" class="w-full border p-2 rounded">
                        </div>
                        <div class="mb-3">
                            <label class="block text-sm font-medium">Password (optional)</label>
                            <input type="password" v-model="publicLinkForm.password" class="w-full border p-2 rounded">
                        </div>
                        <button @click="generatePublicLink" :disabled="generating" class="bg-blue-600 text-white px-4 py-2 rounded w-full">Generate</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    files: Object,
    filters: Object,
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const roles = computed(() => user.value.roles || []);
const isAdminOrHod = computed(() => roles.value.includes('admin') || roles.value.includes('hod'));

// Search & Filter
const filters = useForm({
    search: props.filters?.search || '',
    category: props.filters?.category || '',
});
const smartSearch = ref(false);

async function applyFilters() {
    if (smartSearch.value && filters.search.trim()) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch('/files/smart-search', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ q: filters.search })
        });
        const data = await response.json();
        props.files.data = data.results;
        props.files.from = 1;
        props.files.to = data.results.length;
        props.files.total = data.results.length;
        if (data.interpretation) console.log('AI interpretation:', data.interpretation);
    } else {
        filters.get('/files', { preserveState: true, preserveScroll: true });
    }
}

function resetFilters() {
    filters.search = '';
    filters.category = '';
    applyFilters();
}

function formatSize(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let i = 0;
    while (size >= 1024 && i < units.length - 1) {
        size /= 1024;
        i++;
    }
    return size.toFixed(2) + ' ' + units[i];
}

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString();
}

// Preview modal
const previewModal = ref({ show: false, file: null, url: '' });
const isPdf = computed(() => previewModal.value.file?.mime_type?.includes('pdf'));
const isImage = computed(() => previewModal.value.file?.mime_type?.includes('image'));
const isText = computed(() => previewModal.value.file?.mime_type?.includes('text') ||
                       previewModal.value.file?.mime_type?.includes('json') ||
                       previewModal.value.file?.mime_type?.includes('html'));
const isOfficeDocument = computed(() => {
    if (!previewModal.value.file) return false;
    const ext = previewModal.value.file.original_name.split('.').pop().toLowerCase();
    return ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(ext);
});
const isLargeFile = computed(() => previewModal.value.file?.file_size > 10 * 1024 * 1024);
const googleDocsViewerUrl = computed(() => {
    if (!previewModal.value.file) return '#';
    const fileUrl = `${window.location.origin}/files/${previewModal.value.file.id}/download`;
    return `https://docs.google.com/viewer?url=${encodeURIComponent(fileUrl)}&embedded=true`;
});

function openPreviewModal(file) {
    previewModal.value = { show: true, file, url: `/files/${file.id}/preview` };
    aiPrompt.value = '';
    aiResponse.value = '';
}
function closePreviewModal() { previewModal.value.show = false; }

// AI Summary
const aiResponse = ref('');
async function generateAiSummary(file) {
    if (!file) return;
    aiResponse.value = 'Generating AI summary...';
    try {
        const response = await fetch(`/files/${file.id}/summary`, { headers: { 'Accept': 'application/json' } });
        const contentType = response.headers.get('content-type');
        if (!response.ok || !contentType || !contentType.includes('application/json')) {
            throw new Error(`Server returned ${response.status}`);
        }
        const data = await response.json();
        aiResponse.value = data.summary || data.message || 'No AI summary available';
    } catch (error) {
        console.error(error);
        aiResponse.value = 'Failed to generate summary.';
    }
}

// AI Chat
const aiPrompt = ref('');
async function askAi() {
    if (!previewModal.value.file) return;
    if (!aiPrompt.value.trim()) {
        aiResponse.value = 'Please enter a question.';
        return;
    }
    aiResponse.value = 'AI is thinking...';
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch(`/files/${previewModal.value.file.id}/ai-chat`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ prompt: aiPrompt.value.trim() }),
        });
        const contentType = response.headers.get('content-type');
        if (!response.ok || !contentType || !contentType.includes('application/json')) {
            throw new Error(`Server returned ${response.status}`);
        }
        const data = await response.json();
        aiResponse.value = data.response || data.answer || 'No AI response';
    } catch (error) {
        console.error(error);
        aiResponse.value = 'AI interaction failed.';
    }
}

// Read aloud
function readPreviewAloud() {
    if (!aiResponse.value) return;
    const speech = new SpeechSynthesisUtterance(aiResponse.value);
    speech.lang = 'en-US';
    speech.rate = 1;
    window.speechSynthesis.speak(speech);
}
async function readDocumentAloud(file) {
    try {
        const response = await fetch(`/files/${file.id}/summary`, { headers: { 'Accept': 'application/json' } });
        const data = await response.json();
        const text = data.summary || 'This document has no readable summary';
        const speech = new SpeechSynthesisUtterance(text);
        speech.lang = 'en-US';
        window.speechSynthesis.speak(speech);
    } catch (error) {
        alert('Failed to read document');
    }
}
function stopReading() {
    window.speechSynthesis.cancel();
}

// Optimistic delete + auto-refresh
function deleteFile(file) {
    if (!confirm(`Delete "${file.original_name}"?`)) return;
    const currentData = props.files.data;
    const index = currentData.findIndex(f => f.id === file.id);
    if (index === -1) return;
    currentData.splice(index, 1);
    router.delete(`/files/${file.id}`, {
        preserveScroll: true,
        onError: () => {
            currentData.splice(index, 0, file);
            alert('Failed to delete file. Please try again.');
        },
        onFinish: () => router.reload({ only: ['files'] })
    });
}

// Auto‑refresh every 10 seconds
let refreshInterval = null;
onMounted(() => {
    refreshInterval = setInterval(() => {
        router.reload({ preserveScroll: true, only: ['files', 'filters'] });
    }, 10000);
});
onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});

// Bulk selection
const selectedFiles = ref([]);
const selectAll = ref(false);
const bulkCategoryValue = ref('');

function toggleSelectAll() {
    if (selectAll.value) {
        selectedFiles.value = props.files.data.map(f => f.id);
    } else {
        selectedFiles.value = [];
    }
}
function clearSelection() {
    selectedFiles.value = [];
    selectAll.value = false;
    bulkCategoryValue.value = '';
}
async function bulkDelete() {
    if (!confirm(`Delete ${selectedFiles.value.length} files?`)) return;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    await fetch('/files/bulk/delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({ file_ids: selectedFiles.value })
    });
    router.reload();
}
async function applyBulkCategory() {
    if (!bulkCategoryValue.value) return;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    await fetch('/files/bulk/category', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({ file_ids: selectedFiles.value, category: bulkCategoryValue.value })
    });
    router.reload();
}

// Bulk share modal
const bulkShareModal = ref({ show: false, userId: null, permission: 'read', expires_at: '' });
const bulkShareForm = ref({ search: '', userId: null, permission: 'read', expires_at: '' });
const bulkSearchResults = ref([]);
let bulkSearchTimeout = null;

function openBulkShareModal() {
    bulkShareModal.value.show = true;
    bulkShareForm.value = { search: '', userId: null, permission: 'read', expires_at: '' };
    bulkSearchResults.value = [];
}
async function searchBulkUsers() {
    if (bulkSearchTimeout) clearTimeout(bulkSearchTimeout);
    const q = bulkShareForm.value.search;
    if (q.length < 2) { bulkSearchResults.value = []; return; }
    bulkSearchTimeout = setTimeout(async () => {
        try {
            const res = await fetch(`/files/${props.files.data[0]?.id}/share-users?q=${encodeURIComponent(q)}`);
            bulkSearchResults.value = await res.json();
        } catch { bulkSearchResults.value = []; }
    }, 300);
}
function selectBulkUser(user) {
    bulkShareForm.value.userId = user.id;
    bulkShareForm.value.search = `${user.name} (${user.email})`;
    bulkSearchResults.value = [];
}
async function submitBulkShare() {
    if (!bulkShareForm.value.userId) {
        alert('Please select a user');
        return;
    }
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    await fetch('/files/bulk/share', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({
            file_ids: selectedFiles.value,
            user_id: bulkShareForm.value.userId,
            permission: bulkShareForm.value.permission,
            expires_at: bulkShareForm.value.expires_at
        })
    });
    bulkShareModal.value.show = false;
    router.reload();
}

// Versions modal
const versionsModal = ref({ show: false, file: null, versions: [], loading: false });
async function showVersions(file) {
    versionsModal.value = { show: true, file, versions: [], loading: true };
    try {
        const response = await fetch(`/files/${file.id}/versions`);
        const data = await response.json();
        versionsModal.value.versions = data;
    } catch (error) {
        console.error(error);
    } finally {
        versionsModal.value.loading = false;
    }
}
function closeVersionsModal() { versionsModal.value.show = false; }

// Public link modal
const publicLinkModal = ref({ show: false, file: null, generated: false, url: '', expiresIn: 7, hasPassword: false });
const publicLinkForm = ref({ expires_in_days: 7, password: '' });
const generating = ref(false);

function showPublicLinkModal(file) {
    publicLinkModal.value = { show: true, file, generated: false, url: '', expiresIn: 7, hasPassword: false };
    publicLinkForm.value = { expires_in_days: 7, password: '' };
}
function closePublicLinkModal() { publicLinkModal.value.show = false; }
async function generatePublicLink() {
    generating.value = true;
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch(`/files/${publicLinkModal.value.file.id}/public-link`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(publicLinkForm.value)
        });
        const data = await response.json();
        publicLinkModal.value.generated = true;
        publicLinkModal.value.url = data.url;
        publicLinkModal.value.expiresIn = publicLinkForm.value.expires_in_days;
        publicLinkModal.value.hasPassword = !!publicLinkForm.value.password;
    } catch (error) {
        alert('Failed to generate link');
    } finally {
        generating.value = false;
    }
}
function copyToClipboard(text) {
    navigator.clipboard.writeText(text);
    alert('Link copied to clipboard');
}

// Single share modal
const shareModal = ref({ show: false, file: null });
const shareForm = useForm({ user_id: null, permission: 'read', expires_at: '', search: '' });
const searchResults = ref([]);
let searchTimeout = null;

function openShareModal(file) {
    shareModal.value = { show: true, file };
    shareForm.reset();
    shareForm.search = '';
    searchResults.value = [];
}
function closeShareModal() { shareModal.value.show = false; shareForm.reset(); }
async function searchUsers() {
    if (searchTimeout) clearTimeout(searchTimeout);
    const q = shareForm.search;
    if (q.length < 2) { searchResults.value = []; return; }
    searchTimeout = setTimeout(async () => {
        try {
            const res = await fetch(`/files/${shareModal.value.file.id}/share-users?q=${encodeURIComponent(q)}`);
            searchResults.value = await res.json();
        } catch { searchResults.value = []; }
    }, 300);
}
function selectUser(user) {
    shareForm.user_id = user.id;
    shareForm.search = `${user.name} (${user.email})`;
    searchResults.value = [];
}
function submitShare() {
    if (!shareForm.user_id) { alert('Please select a user'); return; }
    shareForm.post(`/files/${shareModal.value.file.id}/share`, {
        preserveScroll: true,
        onSuccess: () => closeShareModal(),
    });
}

// Reset selection when pagination changes
watch(() => props.files.data, () => {
    selectedFiles.value = [];
    selectAll.value = false;
});
</script>