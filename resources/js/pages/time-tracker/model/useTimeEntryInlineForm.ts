import { computed, watch, type Ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { formatDuration, formatTimeHM } from '@/shared/lib';
import type { TimeEntry } from '@/entities/time-entry';
import { composeRange } from '../lib/composeRange';
import { parseDuration } from '../lib/parseDuration';

interface TimeEntryInlineDraft {
    date: Date;
    start: string;
    stop: string;
    duration: string;
    description: string;
}

type DraftField = keyof TimeEntryInlineDraft;

const FIELDS: DraftField[] = ['date', 'start', 'stop', 'duration', 'description'];

const toDraft = (entry: TimeEntry): TimeEntryInlineDraft => ({
    date: new Date(entry.started_at),
    start: formatTimeHM(entry.started_at),
    stop: entry.stopped_at ? formatTimeHM(entry.stopped_at) : '',
    duration: formatDuration(entry.duration ?? 0),
    description: entry.description,
});

const isSameValue = (left: TimeEntryInlineDraft[DraftField], right: TimeEntryInlineDraft[DraftField]): boolean =>
    left instanceof Date && right instanceof Date
        ? left.toDateString() === right.toDateString()
        : left === right;

/**
 * Edits a finished entry in its row: the day, the start and end times and,
 * for a free-form entry, the description. Every save sends the whole period,
 * because the server requires both datetimes.
 */
export function useTimeEntryInlineForm(projectId: Ref<number>, entry: Ref<TimeEntry>) {
    const form = useForm<TimeEntryInlineDraft>(toDraft(entry.value));

    const isDurationChanged = (): boolean => form.duration !== formatDuration(entry.value.duration ?? 0);

    // An edited duration moves the end: start plus the duration, to the second.
    function composePeriod() {
        const range = composeRange(form.date, form.start, form.stop, entry.value);
        const seconds = isDurationChanged() ? parseDuration(form.duration) : null;

        return seconds === null
            ? range
            : { ...range, stopped_at: new Date(new Date(range.started_at).getTime() + seconds * 1000).toISOString() };
    }

    const payload = () => ({
        ...composePeriod(),
        ...(entry.value.task ? {} : { description: form.description }),
    });

    // Errors come back under the server's field names, not the draft's.
    const errors = computed(() => form.errors as Partial<Record<'started_at' | 'stopped_at' | 'description', string>>);

    const error = computed(() => Object.values(errors.value).find(Boolean));

    // form.isDirty is recalculated asynchronously, so compare with the entry directly.
    function isChanged(): boolean {
        const { started_at, stopped_at, description } = payload();

        return new Date(started_at).getTime() !== new Date(entry.value.started_at).getTime()
            || new Date(stopped_at).getTime() !== new Date(entry.value.stopped_at ?? '').getTime()
            || (description !== undefined && description !== entry.value.description);
    }

    // A reloaded entry refreshes the fields that are not being edited right now.
    watch(entry, (current, previous) => {
        const before = toDraft(previous);
        const after = toDraft(current);

        form.defaults(after);

        FIELDS.forEach((field) => {
            if (isSameValue(form[field], before[field])) {
                form.reset(field);
            }
        });

        if (current.id !== previous.id) form.clearErrors();
    });

    function save(): void {
        if (form.processing || !entry.value.stopped_at) return;

        if (isDurationChanged() && parseDuration(form.duration) === null) {
            form.reset('duration');
            return;
        }

        if (!isChanged()) return;

        form
            .transform(payload)
            .patch(route('projects.time-tracker.update', { project: projectId.value, id: entry.value.id }), {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => form.clearErrors(),
                onError: () => form.reset(),
            });
    }

    return { form, errors, error, save };
}
