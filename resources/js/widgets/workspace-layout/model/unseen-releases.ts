import { computed, ref } from 'vue';
import { useHttp } from '@inertiajs/vue3';
import type { Release } from '@/entities/release';
import type { ServerData } from '@/shared/types';

/** Published releases the current user has not seen yet, newest first. */
export function useUnseenReleases() {
    const releases = ref<Release[]>([]);

    const listHttp = useHttp<Record<string, never>, ServerData<Release[]>>({});
    const seenHttp = useHttp<{ seen_until: string }, { releases_seen_at: string | null }>({ seen_until: '' });

    async function load(): Promise<void> {
        try {
            const response = await listHttp.get(route('releases.unseen'));
            releases.value = response.data;
        } catch {
            releases.value = [];
        }
    }

    /** Marks as seen only what was shown, so a release published meanwhile still shows up next time. */
    async function markSeen(): Promise<boolean> {
        const seenUntil = releases.value
            .map((release) => release.published_at)
            .filter((value): value is string => value !== null)
            .sort((a, b) => Date.parse(b) - Date.parse(a))[0];

        if (!seenUntil) return true;

        seenHttp.seen_until = seenUntil;

        try {
            await seenHttp.post(route('releases.seen'));
            return true;
        } catch {
            return false;
        }
    }

    return {
        releases,
        load,
        markSeen,
        processing: computed(() => seenHttp.processing),
    };
}
