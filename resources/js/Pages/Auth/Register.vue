<template>
    <div class="min-h-screen bg-gray-100 dark:bg-gray-900 flex flex-col">
        <div class="flex-grow flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg max-w-md w-full p-6">
                <div class="text-center mb-6">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Create an Account</h1>
                    <p class="text-gray-600 dark:text-gray-400">Join SIDMS Pro</p>
                </div>

                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name</label>
                        <input type="text" v-model="form.name" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600" />
                        <p v-if="form.errors.name" class="text-red-600 text-sm mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Username</label>
                        <input type="text" v-model="form.username" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600" />
                        <p v-if="form.errors.username" class="text-red-600 text-sm mt-1">{{ form.errors.username }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                        <input type="email" v-model="form.email" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600" />
                        <p v-if="form.errors.email" class="text-red-600 text-sm mt-1">{{ form.errors.email }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password</label>
                        <input type="password" v-model="form.password" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600" />
                        <p v-if="form.errors.password" class="text-red-600 text-sm mt-1">{{ form.errors.password }}</p>
                        <p class="text-xs text-gray-500 mt-1">Minimum 8 characters, one uppercase, one digit, one special character (@$!%*?&).</p>
                    </div>

                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Confirm Password</label>
                        <input type="password" v-model="form.password_confirmation" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600" />
                        <p v-if="form.errors.password_confirmation" class="text-red-600 text-sm mt-1">{{ form.errors.password_confirmation }}</p>
                    </div>

                    <div class="mb-4 flex items-center">
                        <input type="checkbox" v-model="form.terms" id="terms" required class="mr-2">
                        <label for="terms" class="text-sm text-gray-700 dark:text-gray-300">I agree to the Terms of Service and Privacy Policy</label>
                    </div>
                    <p v-if="form.errors.terms" class="text-red-600 text-sm mt-1">{{ form.errors.terms }}</p>

                    <button type="submit" :disabled="form.processing" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-50">
                        {{ form.processing ? 'Registering...' : 'Register' }}
                    </button>
                </form>

                <div class="mt-4 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Already have an account?
                        <Link href="/login" class="text-blue-600 hover:underline">Sign in</Link>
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
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const submit = () => {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>