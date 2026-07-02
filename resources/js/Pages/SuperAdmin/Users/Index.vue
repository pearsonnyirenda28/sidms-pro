<template>
  <AppLayout title="User Management">
    <div class="max-w-6xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">👥 User Management</h1>
        <button @click="showCreate = true" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ New User</button>
      </div>

      <form @submit.prevent="search" class="flex gap-3 mb-6">
        <input v-model="searchQ" type="text" placeholder="Search name or email…" class="flex-1 border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
        <select v-model="deptFilter" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
          <option value="">All departments</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <button type="submit" class="bg-gray-700 text-white px-4 py-2 rounded-lg text-sm">Search</button>
      </form>

      <div class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
          <thead><tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">Role</th><th class="px-4 py-3 text-left">Department</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
            <tr v-for="u in users.data" :key="u.id">
              <td class="px-4 py-3"><div class="text-gray-900 dark:text-white font-medium">{{ u.full_name }}</div><div class="text-gray-400 text-xs">{{ u.email }}</div></td>
              <td class="px-4 py-3 text-gray-500">{{ u.roles?.map(r=>r.name).join(', ') }}</td>
              <td class="px-4 py-3 text-gray-500">{{ u.department_model?.name ?? '—' }}</td>
              <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full" :class="u.is_active?'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400':'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400'">{{ u.is_active?'Active':'Inactive' }}</span></td>
              <td class="px-4 py-3 text-right space-x-2">
                <button @click="toggleStatus(u)" class="text-xs text-yellow-600 hover:underline">{{ u.is_active?'Deactivate':'Activate' }}</button>
                <button @click="forceLogout(u)" class="text-xs text-red-600 hover:underline">Force Logout</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="users.last_page > 1" class="mt-6 flex justify-center gap-2">
        <Link v-for="p in users.last_page" :key="p" :href="`/super/users?page=${p}`" class="px-3 py-1.5 rounded text-sm" :class="p===users.current_page?'bg-blue-600 text-white':'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700'">{{ p }}</Link>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="showCreate" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 w-full max-w-md mx-4">
          <h2 class="text-lg font-bold mb-4 text-gray-900 dark:text-white">+ New User</h2>
          <form @submit.prevent="createUser" class="space-y-3">
            <input v-model="form.full_name" placeholder="Full name" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <input v-model="form.username" placeholder="Username" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <input v-model="form.password" type="password" placeholder="Password" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <input v-model="form.password_confirmation" type="password" placeholder="Confirm password" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <select v-model="form.role" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
              <option value="" disabled>Select role…</option>
              <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.name }}</option>
            </select>
            <select v-model="form.department_id" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm">
              <option value="">No department</option>
              <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
            </select>
            <div class="flex gap-3 pt-2">
              <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white py-2 rounded-lg text-sm font-semibold">Create</button>
              <button type="button" @click="showCreate=false" class="flex-1 bg-gray-200 dark:bg-gray-700 dark:text-gray-200 py-2 rounded-lg text-sm">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ users: Object, departments: Array, roles: Array, filters: Object });
const showCreate  = ref(false);
const searchQ     = ref(props.filters?.search ?? '');
const deptFilter  = ref(props.filters?.department_id ?? '');
const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

const form = useForm({ full_name:'', username:'', email:'', password:'', password_confirmation:'', role:'', department_id:'' });

function search() { router.get('/super/users', { search: searchQ.value, department_id: deptFilter.value }, { preserveState:true }); }
function createUser() { form.post('/super/users', { onSuccess: () => { showCreate.value = false; form.reset(); } }); }

async function toggleStatus(u) {
  await fetch(`/super/users/${u.id}/toggle-status`, { method:'POST', headers:{'X-CSRF-TOKEN':csrf()} });
  router.reload();
}
async function forceLogout(u) {
  if (!confirm(`Force logout ${u.full_name}?`)) return;
  await fetch(`/super/users/${u.id}/force-logout`, { method:'POST', headers:{'X-CSRF-TOKEN':csrf()} });
  alert('User force logged out.');
}
</script>
