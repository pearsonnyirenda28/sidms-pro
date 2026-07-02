<template>
  <AppLayout title="Departments">
    <div class="max-w-5xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">🏛 Departments</h1>
        <button @click="showCreate=true" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ New Department</button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="d in departments" :key="d.id" class="bg-white dark:bg-gray-800 border dark:border-gray-700 rounded-xl p-5">
          <div class="flex items-center gap-3 mb-2">
            <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: d.color }"></span>
            <h3 class="font-semibold text-gray-900 dark:text-white">{{ d.name }}</h3>
            <span class="text-xs px-2 py-0.5 rounded-full ml-auto" :class="d.is_active?'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400':'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-400'">{{ d.is_active?'Active':'Frozen' }}</span>
          </div>
          <p class="text-sm text-gray-500 mb-3">{{ d.description }}</p>
          <div class="flex justify-between text-xs text-gray-400">
            <span>HOD: {{ d.hod?.full_name ?? '—' }}</span>
            <span>{{ d.users_count ?? d.users?.length ?? 0 }} users</span>
          </div>
          <button @click="toggleStatus(d)" class="mt-3 text-xs text-yellow-600 hover:underline">{{ d.is_active?'Freeze Department':'Reactivate' }}</button>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="showCreate" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 w-full max-w-md mx-4">
          <h2 class="text-lg font-bold mb-4 text-gray-900 dark:text-white">+ New Department</h2>
          <form @submit.prevent="create" class="space-y-3">
            <input v-model="form.name" placeholder="Name" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <input v-model="form.code" placeholder="Code (e.g. FIN)" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm" />
            <textarea v-model="form.description" placeholder="Description" rows="3" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm"></textarea>
            <input v-model="form.color" type="color" class="w-full h-10 border dark:border-gray-600 rounded-lg" />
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
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ departments: Array });
const showCreate = ref(false);
const form = useForm({ name:'', code:'', description:'', color:'#3B82F6' });
const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

function create() { form.post('/departments', { onSuccess: () => { showCreate.value=false; form.reset(); } }); }
async function toggleStatus(d) {
  await fetch(`/super/departments/${d.id}/toggle`, { method:'POST', headers:{'X-CSRF-TOKEN':csrf()} });
  router.reload();
}
</script>
