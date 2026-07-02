<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Profile Information</h2>
            <p class="mt-1 text-sm text-gray-600">Update your account's profile information and email address.</p>
        </header>

        <form @submit.prevent="updateProfile" class="mt-6 space-y-6">
            <div class="grid grid-cols-1 gap-6">
                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" v-model="form.name" required class="mt-1 block w-full border rounded-md p-2" />
                    <p v-if="form.errors.name" class="text-red-600 text-sm mt-1">{{ form.errors.name }}</p>
                </div>

                <!-- Username -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Username</label>
                    <input type="text" v-model="form.username" required class="mt-1 block w-full border rounded-md p-2" />
                    <p v-if="form.errors.username" class="text-red-600 text-sm mt-1">{{ form.errors.username }}</p>
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" v-model="form.email" required class="mt-1 block w-full border rounded-md p-2" />
                    <p v-if="form.errors.email" class="text-red-600 text-sm mt-1">{{ form.errors.email }}</p>
                </div>

                <!-- Profile Photo (if Jetstream manages profile photos) -->
                <div v-if="$page.props.jetstream.managesProfilePhotos">
                    <label class="block text-sm font-medium text-gray-700">Profile Photo</label>
                    <input type="file" @input="form.photo = $event.target.files[0]" class="mt-1" />
                    <p v-if="form.errors.photo" class="text-red-600 text-sm mt-1">{{ form.errors.photo }}</p>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50">
                    Save
                </button>
                <div v-if="recentlySuccessful" class="text-sm text-green-600">Saved.</div>
            </div>
        </form>
    </section>
</template>

<script setup>
import { useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;

const form = useForm({
    name: user.name,
    username: user.username,
    email: user.email,
    photo: null,
});

const updateProfile = () => {
    form.post(route('user-profile-information.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset('photo'),
    });
};
</script>