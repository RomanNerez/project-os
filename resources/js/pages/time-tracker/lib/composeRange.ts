import { formatTimeHM } from '@/shared/lib';
import type { TimeEntry } from '@/entities/time-entry';

export interface TimeEntryRange {
    started_at: string;
    stopped_at: string;
}

const DAY_MS = 86_400_000;

const startOfDay = (date: Date): Date => new Date(date.getFullYear(), date.getMonth(), date.getDate());

/** Whole local days between the days of two datetimes. */
const daysBetween = (from: Date, to: Date): number =>
    Math.round((startOfDay(to).getTime() - startOfDay(from).getTime()) / DAY_MS);

/** `time` (`HH:mm`) on `day`; an untouched time keeps the seconds of `original`. */
function composeTime(day: Date, time: string, original: Date): Date {
    const [hours, minutes] = time.split(':').map(Number);
    const isUnchanged = time === formatTimeHM(original.toISOString());

    return new Date(
        day.getFullYear(),
        day.getMonth(),
        day.getDate(),
        hours,
        minutes,
        isUnchanged ? original.getSeconds() : 0,
        isUnchanged ? original.getMilliseconds() : 0,
    );
}

/**
 * Builds the entry's period from the edited day and `HH:mm` times (local time).
 * When only the day changes, the end keeps its day offset from the start, so the
 * duration stays the same. Otherwise an end that is not after the start belongs
 * to the next day: the session goes over midnight.
 */
export function composeRange(date: Date, start: string, stop: string, entry: TimeEntry): TimeEntryRange {
    const originalStart = new Date(entry.started_at);
    const originalStop = new Date(entry.stopped_at ?? entry.started_at);

    const startedAt = composeTime(date, start, originalStart);
    const stoppedAt = composeTime(date, stop, originalStop);

    const isOnlyDayChanged = start === formatTimeHM(entry.started_at) && stop === formatTimeHM(originalStop.toISOString());

    if (isOnlyDayChanged) {
        stoppedAt.setDate(stoppedAt.getDate() + daysBetween(originalStart, originalStop));
    } else if (stoppedAt <= startedAt) {
        stoppedAt.setDate(stoppedAt.getDate() + 1);
    }

    return { started_at: startedAt.toISOString(), stopped_at: stoppedAt.toISOString() };
}
