import { watch, type Ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import type { Release } from '@/entities/release';

export interface ReleaseDraft {
    version: string;
    body: string;
}

function toReleaseDraft(release: Release | null): ReleaseDraft {
    return release ? { version: release.version, body: release.body } : { version: '', body: '' };
}

export function useReleaseForm(release: Ref<Release | null>, onDone: () => void) {
    const form = useForm<ReleaseDraft>(toReleaseDraft(null));
    const options = { onSuccess: onDone, preserveScroll: true };

    function reset(): void {
        form.defaults(toReleaseDraft(release.value));
        form.reset();
        form.clearErrors();
    }

    watch(release, reset, { immediate: true });

    function submit(): void {
        release.value
            ? form.patch(route('settings.releases.update', { release: release.value.id }), options)
            : form.post(route('settings.releases.store'), options);
    }

    function remove(): void {
        if (!release.value) return;

        form.delete(route('settings.releases.destroy', { release: release.value.id }), options);
    }

    return { form, submit, remove, reset };
}
