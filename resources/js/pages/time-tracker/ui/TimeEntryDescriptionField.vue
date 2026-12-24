<script setup lang="ts">
defineProps<{
    disabled?: boolean;
    invalid?: boolean;
}>();

const description = defineModel<string>({ required: true });

const emit = defineEmits<{
    save: [];
}>();
</script>

<template>
    <InputText
        v-model="description"
        placeholder="Назва запису"
        :disabled="disabled"
        :invalid="invalid"
        aria-label="Назва запису"
        size="small"
        fluid
        class="!border-transparent !bg-transparent !px-2 !py-0.5 !text-sm !font-medium !shadow-none hover:!border-[var(--p-inputtext-border-color)] focus:!border-[var(--p-inputtext-focus-border-color)]"
        @blur="emit('save')"
        @keydown.enter.prevent="emit('save')"
    />
</template>
