export const TIME_TRACKER_MODE = {
    TASK: 'task',
    FREE: 'free',
} as const;

export type TimeTrackerMode = typeof TIME_TRACKER_MODE[keyof typeof TIME_TRACKER_MODE];

export const TIME_TRACKER_MODE_OPTIONS: { value: TimeTrackerMode; label: string }[] = [
    { value: TIME_TRACKER_MODE.TASK, label: 'Задача' },
    { value: TIME_TRACKER_MODE.FREE, label: 'Довільна назва' },
];

export const TIME_TRACKER_INPUT = {
    TIMER: 'timer',
    MANUAL: 'manual',
} as const;

export type TimeTrackerInput = typeof TIME_TRACKER_INPUT[keyof typeof TIME_TRACKER_INPUT];

export interface TimeEntryDraft {
    description: string;
    task_id: number | null;
    date: Date;
    start: string;
    stop: string;
}

export const emptyTimeEntryDraft = (): TimeEntryDraft => ({
    description: '',
    task_id: null,
    date: new Date(),
    start: '',
    stop: '',
});
