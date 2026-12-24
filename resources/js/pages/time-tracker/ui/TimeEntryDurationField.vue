<script setup lang="ts">
defineProps<{
    disabled?: boolean;
}>();

const duration = defineModel<string>({ required: true });

const emit = defineEmits<{
    save: [];
}>();
</script>

<template>
    <InputText
        v-model="duration"
        :disabled="disabled"
        placeholder="00:00:00"
        aria-label="Тривалість запису"
        class="!w-[calc(8ch+1rem+2px)] !rounded-md !border-transparent !bg-transparent !px-2 !py-0.5 text-center !font-mono !text-sm tabular-nums !text-[inherit] !shadow-none hover:!border-[var(--p-inputtext-border-color)] focus:!border-[var(--p-inputtext-focus-border-color)]"
        @blur="emit('save')"
        @keydown.enter.prevent="emit('save')"
    />
</template>
