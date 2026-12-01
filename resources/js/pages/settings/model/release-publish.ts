import { useForm } from '@inertiajs/vue3';
import type { Release } from '@/entities/release';

export function isReleasePublished(release: Pick<Release, 'published_at'>): boolean {
    return release.published_at !== null;
}

/** Publishes a draft or takes a published release back to drafts. */
export function useReleasePublish() {
    const form = useForm({});
    const options = { preserveScroll: true };

    function toggle(release: Release): void {
        isReleasePublished(release)
            ? form.delete(route('settings.releases.unpublish', { release: release.id }), options)
            : form.post(route('settings.releases.publish', { release: release.id }), options);
    }

    return { form, toggle };
}
