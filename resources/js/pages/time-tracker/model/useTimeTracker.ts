import { computed, ref, watch, type Ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { formatTimeHM } from '@/shared/lib';
import type { TimeEntry, TimeEntryID } from '@/entities/time-entry';
import { composeNewRange } from '../lib/composeRange';
import {
    emptyTimeEntryDraft,
    TIME_TRACKER_INPUT,
    TIME_TRACKER_MODE,
    type TimeEntryDraft,
    type TimeTrackerInput,
    type TimeTrackerMode,
} from './types';

export function useTimeTracker() {
    const form = useForm<TimeEntryDraft>(emptyTimeEntryDraft());
    const mode = ref<TimeTrackerMode>(TIME_TRACKER_MODE.TASK);
    const inputMode = ref<TimeTrackerInput>(TIME_TRACKER_INPUT.TIMER);
    const options = { preserveScroll: true };

    // A manual entry starts as "now - now": the user moves the times from there.
    function fillCurrentTime(): void {
        const now = formatTimeHM(new Date().toISOString());

        form.start = now;
        form.stop = now;
    }

    watch(inputMode, (input) => {
        if (input === TIME_TRACKER_INPUT.MANUAL) {
            fillCurrentTime();
        }
    });

    // The period comes back under the server's field names, not the draft's.
    const rangeErrors = computed(() => form.errors as Partial<Record<'started_at' | 'stopped_at', string>>);

    const subject = (data: TimeEntryDraft) => mode.value === TIME_TRACKER_MODE.TASK
        ? { task_id: data.task_id, description: null }
        : { task_id: null, description: data.description };

    function start(projectId: number): void {
        form.transform(subject).post(route('projects.time-tracker.start', { project: projectId }), {
            ...options,
            onSuccess: () => form.reset('description', 'task_id'),
        });
    }

    /** Adds a finished entry for the picked day; the running timer keeps going. */
    function add(projectId: number): void {
        form.transform((data) => ({
            ...subject(data),
            ...composeNewRange(data.date, data.start, data.stop),
        })).post(route('projects.time-tracker.store', { project: projectId }), {
            ...options,
            onSuccess: () => {
                form.reset('description', 'task_id');
                fillCurrentTime();
            },
        });
    }

    function stop(projectId: number): void {
        router.post(route('projects.time-tracker.stop', { project: projectId }), {}, options);
    }

    return { form, mode, inputMode, rangeErrors, start, add, stop };
}

export function useDeleteTimeEntry() {
    const processing = ref(false);

    function destroy(projectId: number, timeEntryId: TimeEntryID, { onSuccess }: { onSuccess?: () => void } = {}): void {
        if (processing.value) return;

        router.delete(route('projects.time-tracker.destroy', { project: projectId, id: timeEntryId }), {
            preserveScroll: true,
            onStart: () => {
                processing.value = true;
            },
            onSuccess: () => onSuccess?.(),
            onFinish: () => {
                processing.value = false;
            },
        });
    }

    return { processing, destroy };
}

/**
 * Starts a new entry with the same task or free-form description as the given one.
 * The server stops the running timer first, so this also works for the running entry.
 */
export function useResumeTimeEntry(projectId: Ref<number>, entry: Ref<TimeEntry>) {
    const form = useForm<{ task_id: number | null; description: string | null }>({ task_id: null, description: null });

    const error = computed(() => Object.values(form.errors).find(Boolean));

    function resume(): void {
        if (form.processing) return;

        const { task, description } = entry.value;

        form
            .transform(() => task
                ? { task_id: task.id, description: null }
                : { task_id: null, description },
            )
            .post(route('projects.time-tracker.start', { project: projectId.value }), { preserveScroll: true });
    }

    return { resume, processing: computed(() => form.processing), error };
}
