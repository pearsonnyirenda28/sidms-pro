<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900 flex flex-col">
        <div class="flex-grow flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg max-w-md w-full p-6">
                <div class="text-center mb-6">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">SIDMS Pro</h1>
                    <p class="text-gray-600 dark:text-gray-400">Sign in to your account</p>
                </div>

                <form @submit.prevent="submit">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                        <input
                            type="email"
                            v-model="form.email"
                            required
                            autocomplete="email"
                            class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600"
                        />
                        <p v-if="form.errors.email" class="text-red-600 text-sm mt-1">{{ form.errors.email }}</p>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password</label>
                        <input
                            type="password"
                            v-model="form.password"
                            required
                            autocomplete="current-password"
                            class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600"
                        />
                        <p v-if="form.errors.password" class="text-red-600 text-sm mt-1">{{ form.errors.password }}</p>
                    </div>

                    <div class="flex items-center justify-between mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" v-model="form.remember" class="mr-2">
                            <span class="text-sm text-gray-700 dark:text-gray-300">Remember me</span>
                        </label>
                        <Link href="/forgot-password" class="text-sm text-blue-600 hover:underline">Forgot password?</Link>
                    </div>

                    <button type="submit" :disabled="form.processing" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-50">
                        {{ form.processing ? 'Signing in...' : 'Sign In' }}
                    </button>
                </form>

                <div class="mt-4 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Don't have an account?
                        <Link href="/register" class="text-blue-600 hover:underline">Register</Link>
                    </p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="text-center py-4 text-xs text-gray-500 dark:text-gray-400">
            &copy; {{ new Date().getFullYear() }} SIDMS Pro. Developed by <span class="font-medium">Bl@de_zar (Pearson Nyirenda)</span>. All rights reserved.
        </footer>
    </div>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>