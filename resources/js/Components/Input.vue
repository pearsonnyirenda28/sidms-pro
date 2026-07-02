<template>
    <input
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        v-bind="$attrs"
    />
</template>

<script setup>
defineProps({
    modelValue: String,
});
defineEmits(['update:modelValue']);
</script>