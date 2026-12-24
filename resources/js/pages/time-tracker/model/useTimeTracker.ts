import { computed, ref, type Ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import type { TimeEntry, TimeEntryID } from '@/entities/time-entry';
import {
    emptyTimeEntryDraft,
    TIME_TRACKER_MODE,
    type TimeEntryDraft,
    type TimeTrackerMode,
} from './types';

export function useTimeTracker() {
    const form = useForm<TimeEntryDraft>(emptyTimeEntryDraft());
    const mode = ref<TimeTrackerMode>(TIME_TRACKER_MODE.TASK);
    const options = { preserveScroll: true };

    function start(projectId: number): void {
        form.transform((data) => mode.value === TIME_TRACKER_MODE.TASK
            ? { ...data, description: null }
            : { ...data, task_id: null },
        ).post(route('projects.time-tracker.start', { project: projectId }), {
            ...options,
            onSuccess: () => form.reset('description', 'task_id'),
        });
    }

    function stop(projectId: number): void {
        router.post(route('projects.time-tracker.stop', { project: projectId }), {}, options);
    }

    return { form, mode, start, stop };
}

export function deleteTimeEntry(projectId: number, timeEntryId: TimeEntryID): void {
    router.delete(route('projects.time-tracker.destroy', { project: projectId, id: timeEntryId }), { preserveScroll: true });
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
