/**
 * Seconds from a strict `HH:MM:SS` (hours may go past 24, minutes and seconds
 * are exactly two digits). Returns null for anything else and for a zero duration.
 */
export function parseDuration(value: string): number | null {
    const match = value.trim().match(/^(\d{1,3}):([0-5]\d):([0-5]\d)$/);

    if (!match) return null;

    const [, hours, minutes, seconds] = match;
    const total = Number(hours) * 3600 + Number(minutes) * 60 + Number(seconds);

    return total > 0 ? total : null;
}
