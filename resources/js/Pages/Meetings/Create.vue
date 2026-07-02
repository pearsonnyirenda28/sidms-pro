<template>
  <AppLayout title="Schedule Meeting">
    <div class="max-w-2xl mx-auto px-4 py-8">
      <h1 class="text-2xl font-bold mb-6 text-gray-900 dark:text-white">📅 Schedule Board Meeting</h1>
      <form @submit.prevent="submit" class="space-y-5 bg-white dark:bg-gray-800 rounded-2xl shadow p-6 border dark:border-gray-700">

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Meeting Title *</label>
          <input v-model="form.title" type="text" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Q2 Budget Review" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Agenda</label>
          <textarea v-model="form.agenda" rows="4" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="1. Opening&#10;2. Budget discussion&#10;3. Action items"></textarea>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scheduled Date & Time *</label>
            <input v-model="form.scheduled_at" type="datetime-local" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none" />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Department</label>
            <select v-model="form.department_id" :disabled="form.is_global" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
              <option value="">— Select Department —</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Invite Roles</label>
          <div class="flex flex-wrap gap-2">
            <label v-for="role in allRoles" :key="role" class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400 cursor-pointer">
              <input type="checkbox" :value="role" v-model="form.invited_roles" class="rounded text-blue-600" />
              {{ roleLabel(role) }}
            </label>
          </div>
        </div>

        <div class="flex items-center gap-6">
          <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-600 dark:text-gray-400">
            <input type="checkbox" v-model="form.is_global" class="rounded text-blue-600" @change="form.department_id = null" />
            Global meeting (all departments)
          </label>
          <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-600 dark:text-gray-400">
            <input type="checkbox" v-model="form.waiting_room" class="rounded text-blue-600" />
            Enable waiting room
          </label>
        </div>

        <div v-if="form.require_password">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Meeting Password</label>
          <input v-model="form.meeting_password" type="text" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none" />
        </div>

        <div class="flex gap-3 pt-2">
          <button type="submit" :disabled="form.processing"
            class="flex-1 bg-blue-600 hover:bg-blue-500 disabled:opacity-60 text-white py-2.5 rounded-lg font-semibold text-sm transition">
            {{ form.processing ? 'Scheduling…' : '📅 Schedule Meeting' }}
          </button>
          <Link :href="route('meetings.index')" class="px-4 py-2.5 border dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
            Cancel
          </Link>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { route } from 'ziggy-js';

const props = defineProps({ departments: Array });

const allRoles = ['super_user','executive_boss','personal_assistant','hod','department_staff','auditor'];
const roleLabel = r => ({ super_user:'Super User', executive_boss:'Executive Boss', personal_assistant:'Personal Assistant', hod:'Head of Department', department_staff:'Staff', auditor:'Auditor' })[r] ?? r;

const form = useForm({
  title:            '',
  agenda:           '',
  department_id:    null,
  is_global:        false,
  scheduled_at:     '',
  invited_roles:    [],
  require_password: false,
  meeting_password: '',
  waiting_room:     true,
});

function submit() { form.post(route('meetings.store')); }
</script>
