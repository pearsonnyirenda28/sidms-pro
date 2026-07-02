<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        <div class="max-w-3xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
            <!-- Back to Dashboard -->
            <div class="mb-6">
                <Link href="/dashboard" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Dashboard
                </Link>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Upload a New File</h1>

                <form @submit.prevent="submit">
                    <!-- Drag & Drop Zone -->
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                        class="border-2 border-dashed rounded-lg p-8 text-center transition-all duration-200"
                        :class="isDragging ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-300 dark:border-gray-600'"
                    >
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3v-6" />
                        </svg>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            {{ isDragging ? 'Drop your file here' : 'Drag & drop a file here, or click to select' }}
                        </p>
                        <input
                            type="file"
                            ref="fileInput"
                            @change="handleFileSelect"
                            class="hidden"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.gif"
                        />
                        <button type="button" @click="$refs.fileInput.click()" class="mt-4 inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Select File
                        </button>
                    </div>

                    <!-- Selected File Preview -->
                    <div v-if="form.file" class="mt-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-medium">{{ form.file.name }}</p>
                                <p class="text-sm text-gray-500">{{ formatSize(form.file.size) }}</p>
                            </div>
                            <button @click="clearFile" type="button" class="text-red-600 hover:text-red-800">Remove</button>
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category *</label>
                        <select v-model="form.category" required class="block w-full border rounded-md p-2 dark:bg-gray-700">
                            <option value="">Select a category</option>
                            <option value="finance">Finance</option>
                            <option value="legal">Legal</option>
                            <option value="technical">Technical</option>
                            <option value="medical">Medical</option>
                            <option value="personal">Personal</option>
                            <option value="other">Other</option>
                        </select>
                        <p v-if="form.errors.category" class="mt-1 text-sm text-red-600">{{ form.errors.category }}</p>
                    </div>

                    <!-- Description -->
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description (optional)</label>
                        <textarea v-model="form.description" rows="3" class="block w-full border rounded-md p-2 dark:bg-gray-700"></textarea>
                    </div>

                    <!-- Public checkbox -->
                    <div class="mt-4 flex items-center">
                        <input type="checkbox" v-model="form.is_public" class="h-4 w-4 text-blue-600 rounded">
                        <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Make this file publicly accessible</label>
                    </div>

                    <!-- Buttons -->
                    <div class="mt-6 flex justify-end space-x-3">
                        <Link href="/files" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Uploading...' : 'Upload File' }}
                        </button>
                    </div>
                </form>

                <!-- Flash success -->
                <div v-if="$page.props.flash && $page.props.flash.success" class="mt-4 p-3 bg-green-100 text-green-700 rounded-md">
                    {{ $page.props.flash.success }}
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    file: null,
    category: '',
    description: '',
    is_public: false,
});

const isDragging = ref(false);
const fileInput = ref(null);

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

function handleDrop(e) {
    isDragging.value = false;
    const files = e.dataTransfer.files;
    if (files.length) {
        form.file = files[0];
    }
}

function handleFileSelect(e) {
    const files = e.target.files;
    if (files.length) {
        form.file = files[0];
    }
}

function clearFile() {
    form.file = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

const submit = () => {
    form.post('/files/upload', {
        onSuccess: () => {
            form.reset();
            clearFile();
        },
    });
};
</script>