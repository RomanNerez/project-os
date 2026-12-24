export const TIME_TRACKER_MODE = {
    TASK: 'task',
    FREE: 'free',
} as const;

export type TimeTrackerMode = typeof TIME_TRACKER_MODE[keyof typeof TIME_TRACKER_MODE];

export const TIME_TRACKER_MODE_OPTIONS: { value: TimeTrackerMode; label: string }[] = [
    { value: TIME_TRACKER_MODE.TASK, label: 'Задача' },
    { value: TIME_TRACKER_MODE.FREE, label: 'Довільна назва' },
];

export interface TimeEntryDraft {
    description: string;
    task_id: number | null;
}

export const emptyTimeEntryDraft = (): TimeEntryDraft => ({
    description: '',
    task_id: null,
});
