<script setup lang="ts">
import { computed, ref, toRefs } from 'vue';
import { formatDuration, formatTimeHM } from '@/shared/lib';
import type { TimeEntry } from '@/entities/time-entry';
import { useResumeTimeEntry } from '../model/useTimeTracker';
import { useTimeEntryInlineForm } from '../model/useTimeEntryInlineForm';
import TimeEntryDeleteModal from './TimeEntryDeleteModal.vue';
import TimeEntryDescriptionField from './TimeEntryDescriptionField.vue';
import TimeEntryDurationField from './TimeEntryDurationField.vue';
import TimeEntryTimeRange from './TimeEntryTimeRange.vue';

const props = defineProps<{
    projectId: number;
    entry: TimeEntry;
}>();

const { projectId, entry } = toRefs(props);

const { form, errors, error: editError, save } = useTimeEntryInlineForm(projectId, entry);
const { resume, processing: resuming, error: resumeError } = useResumeTimeEntry(projectId, entry);

const error = computed(() => editError.value ?? resumeError.value);

const deleteDialogVisible = ref(false);
</script>

<template>
    <div class="flex flex-col gap-1 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <TimeEntryDescriptionField
                    v-if="entry.stopped_at && !entry.task"
                    v-model="form.description"
                    :disabled="form.processing"
                    :invalid="Boolean(errors.description)"
                    @save="save"
                />
                <p v-else class="flex items-center gap-1.5 text-sm font-medium">
                    <i
                        v-if="entry.task"
                        class="pi pi-check-square shrink-0 text-sm text-primary"
                        title="Задача"
                    />
                    <span class="truncate">{{ entry.description }}</span>
                </p>
            </div>

            <TimeEntryTimeRange
                v-if="entry.stopped_at"
                v-model:date="form.date"
                v-model:start="form.start"
                v-model:stop="form.stop"
                :disabled="form.processing"
                :invalid="Boolean(errors.started_at || errors.stopped_at)"
                class="shrink-0"
                @save="save"
            />
            <span v-else class="shrink-0 text-sm tabular-nums text-gray-500 dark:text-gray-400">
                {{ formatTimeHM(entry.started_at) }}
            </span>

            <TimeEntryDurationField
                v-if="entry.stopped_at"
                v-model="form.duration"
                :disabled="form.processing"
                class="shrink-0"
                @save="save"
            />
            <span v-else class="shrink-0 font-mono text-sm tabular-nums">
                {{ entry.duration === null ? '—' : formatDuration(entry.duration) }}
            </span>

            <Button
                icon="pi pi-play"
                text
                size="small"
                aria-label="Відновити роботу"
                :disabled="resuming"
                @click="resume"
            />

            <Button
                icon="pi pi-trash"
                severity="danger"
                text
                size="small"
                aria-label="Видалити запис"
                @click="deleteDialogVisible = true"
            />
        </div>

        <small v-if="error" class="text-red-500">{{ error }}</small>

        <TimeEntryDeleteModal
            v-model:visible="deleteDialogVisible"
            :project-id="projectId"
            :time-entry-id="entry.id"
            :description="entry.description"
        />
    </div>
</template>
