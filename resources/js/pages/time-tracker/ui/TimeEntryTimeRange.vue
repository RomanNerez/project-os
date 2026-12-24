<script setup lang="ts">
import { ref } from 'vue';
import { formatTimeHM } from '@/shared/lib';

defineProps<{
    disabled?: boolean;
    invalid?: boolean;
}>();

const date = defineModel<Date>('date', { required: true });
const start = defineModel<string>('start', { required: true });
const stop = defineModel<string>('stop', { required: true });

const emit = defineEmits<{
    save: [];
}>();

const dayPicker = ref<{ toggle: (event: Event) => void; hide: () => void } | null>(null);

/** `HH:mm` as a Date on an arbitrary day: the time picker only reads the time. */
function toTime(value: string): Date {
    const [hours, minutes] = value.split(':').map(Number);
    const time = new Date();

    time.setHours(hours, minutes, 0, 0);

    return time;
}

function setStart(value: unknown): void {
    if (value instanceof Date) start.value = formatTimeHM(value.toISOString());
}

function setStop(value: unknown): void {
    if (value instanceof Date) stop.value = formatTimeHM(value.toISOString());
}

function pickDay(value: unknown): void {
    if (!(value instanceof Date)) return;

    date.value = value;
    dayPicker.value?.hide();
    emit('save');
}

const timeInputClass = '!w-[4.5rem] !border-transparent !bg-transparent !px-2 !py-0.5 text-center !text-sm tabular-nums !shadow-none hover:!border-[var(--p-inputtext-border-color)] focus:!border-[var(--p-inputtext-focus-border-color)]';
</script>

<template>
    <div class="flex items-center gap-0.5 text-sm text-gray-500 dark:text-gray-400">
        <DatePicker
            :model-value="toTime(start)"
            time-only
            hour-format="24"
            :show-on-focus="false"
            :disabled="disabled"
            :invalid="invalid"
            :input-class="timeInputClass"
            aria-label="Час початку"
            @update:model-value="setStart"
            @blur="emit('save')"
            @keydown.enter="emit('save')"
        />
        <span>-</span>
        <DatePicker
            :model-value="toTime(stop)"
            time-only
            hour-format="24"
            :show-on-focus="false"
            :disabled="disabled"
            :invalid="invalid"
            :input-class="timeInputClass"
            aria-label="Час завершення"
            @update:model-value="setStop"
            @blur="emit('save')"
            @keydown.enter="emit('save')"
        />
        <Button
            icon="pi pi-calendar"
            text
            severity="secondary"
            size="small"
            :disabled="disabled"
            aria-label="Змінити день запису"
            @click="dayPicker?.toggle($event)"
        />
        <Popover ref="dayPicker">
            <DatePicker
                :model-value="date"
                inline
                @update:model-value="pickDay"
            />
        </Popover>
    </div>
</template>
