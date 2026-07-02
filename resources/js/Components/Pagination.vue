<template>
    <div v-if="links && links.length > 0" class="flex flex-wrap items-center justify-between mt-4">
        <div class="text-sm text-gray-700 dark:text-gray-300">
            Showing {{ from }} to {{ to }} of {{ total }} results
        </div>
        <div class="flex space-x-1">
            <Link
                v-for="link in links"
                :key="link.label"
                :href="link.url || '#'"
                class="px-3 py-1 rounded-md text-sm"
                :class="link.active ? 'bg-blue-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300'"
                v-html="link.label"
            />
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    links: Array,
    from: Number,
    to: Number,
    total: Number,
});
</script>