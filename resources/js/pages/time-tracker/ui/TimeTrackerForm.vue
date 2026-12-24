<script setup lang="ts">
import { computed, ref, toRef, watch } from 'vue';
import { formatDuration } from '@/shared/lib';
import type { TimeEntry } from '@/entities/time-entry';
import { TaskSelect, type TaskOption } from '@/entities/task';
import { TIME_TRACKER_INPUT, TIME_TRACKER_MODE, TIME_TRACKER_MODE_OPTIONS } from '../model/types';
import { useElapsedSeconds } from '../model/useElapsedSeconds';
import { useTimeTracker } from '../model/useTimeTracker';
import TimeEntryTimeRange from './TimeEntryTimeRange.vue';

const props = defineProps<{
    running: TimeEntry | null;
    serverTime: string;
    projectId: number;
}>();

const { form, mode, inputMode, rangeErrors, start, add, stop } = useTimeTracker();

const isRunning = computed(() => props.running !== null);

const isManual = computed(() => inputMode.value === TIME_TRACKER_INPUT.MANUAL);

// A running timer owns the form: no manual entry until it is stopped.
watch(isRunning, (running) => {
    if (running) {
        inputMode.value = TIME_TRACKER_INPUT.TIMER;
    }
}, { immediate: true });

const INPUT_MODE_BUTTONS = [
    { value: TIME_TRACKER_INPUT.TIMER, icon: 'pi pi-clock', label: 'Таймер' },
    { value: TIME_TRACKER_INPUT.MANUAL, icon: 'pi pi-pencil', label: 'Додати вручну' },
];

const submitButton = computed(() => {
    if (isManual.value) {
        return { label: 'Додати', icon: 'pi pi-plus', severity: 'primary' };
    }

    return isRunning.value
        ? { label: 'Стоп', icon: 'pi pi-stop-circle', severity: 'danger' }
        : { label: 'Старт', icon: 'pi pi-play-circle', severity: 'primary' };
});

const displayedMode = computed(() => {
    if (props.running === null) {
        return mode.value;
    }

    return props.running.task ? TIME_TRACKER_MODE.TASK : TIME_TRACKER_MODE.FREE;
});

const isTaskMode = computed(() => displayedMode.value === TIME_TRACKER_MODE.TASK);

const selectedTask = ref<TaskOption | null>(null);

watch(selectedTask, (task) => {
    form.task_id = task?.id ?? null;
});

watch(() => form.task_id, (id) => {
    if (id === null) {
        selectedTask.value = null;
    }
});

watch([mode, inputMode], () => form.clearErrors());

const elapsed = useElapsedSeconds(
    computed(() => props.running?.started_at ?? null),
    toRef(props, 'serverTime'),
);

function submit(): void {
    if (isManual.value) {
        add(props.projectId);
    } else if (isRunning.value) {
        stop(props.projectId);
    } else {
        start(props.projectId);
    }
}
</script>

<template>
    <form
        class="flex flex-col gap-3 rounded-lg border border-[var(--p-content-border-color)] bg-[var(--p-content-background)] p-4 shadow-sm"
        @submit.prevent="submit"
    >
        <SelectButton
            :model-value="displayedMode"
            :options="TIME_TRACKER_MODE_OPTIONS"
            option-label="label"
            option-value="value"
            :allow-empty="false"
            :disabled="isRunning"
            size="small"
            class="self-start"
            @update:model-value="mode = $event"
        />

        <div class="flex flex-col gap-3 lg:flex-row lg:items-start">
            <div class="min-w-0 flex-1">
                <InputText
                    v-if="isRunning"
                    :model-value="running!.description"
                    readonly
                    fluid
                />
                <template v-else-if="isTaskMode">
                    <TaskSelect
                        v-model="selectedTask"
                        :invalid="Boolean(form.errors.task_id)"
                        :project-id="projectId"
                        show-clear
                    />
                    <small v-if="form.errors.task_id" class="text-red-500">{{ form.errors.task_id }}</small>
                </template>
                <template v-else>
                    <InputText
                        v-model="form.description"
                        placeholder="Над чим працюєте?"
                        :invalid="Boolean(form.errors.description)"
                        autofocus
                        fluid
                    />
                    <small v-if="form.errors.description" class="text-red-500">{{ form.errors.description }}</small>
                </template>
            </div>

            <div class="flex items-start justify-between gap-3 lg:justify-end">
                <div v-if="isManual" class="flex flex-col">
                    <TimeEntryTimeRange
                        v-model:date="form.date"
                        v-model:start="form.start"
                        v-model:stop="form.stop"
                        :disabled="form.processing"
                        :invalid="Boolean(rangeErrors.started_at || rangeErrors.stopped_at)"
                        outlined
                    />
                    <small v-if="rangeErrors.started_at" class="text-red-500">{{ rangeErrors.started_at }}</small>
                    <small v-if="rangeErrors.stopped_at" class="text-red-500">{{ rangeErrors.stopped_at }}</small>
                </div>
                <span
                    v-else
                    class="self-center font-mono text-xl tabular-nums"
                    :class="isRunning ? 'text-primary' : 'text-muted-color'"
                >
                    {{ formatDuration(elapsed) }}
                </span>

                <!-- The mode buttons take the submit button's height and never stretch it. -->
                <div class="relative shrink-0" :class="{ 'pr-7': !isRunning }">
                    <Button
                        type="submit"
                        :label="submitButton.label"
                        :icon="submitButton.icon"
                        :severity="submitButton.severity"
                        :loading="form.processing"
                        class="w-28 shrink-0"
                    />

                    <div v-if="!isRunning" class="absolute inset-y-0 right-0 flex flex-col justify-between">
                        <Button
                            v-for="button in INPUT_MODE_BUTTONS"
                            :key="button.value"
                            type="button"
                            :icon="button.icon"
                            :text="inputMode !== button.value"
                            :severity="inputMode === button.value ? 'primary' : 'secondary'"
                            size="small"
                            :aria-label="button.label"
                            :aria-pressed="inputMode === button.value"
                            v-tooltip.left="button.label"
                            class="!h-[calc(50%-1px)] !w-6 !p-0 [&_.p-button-icon]:!text-xs"
                            @click="inputMode = button.value"
                        />
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
