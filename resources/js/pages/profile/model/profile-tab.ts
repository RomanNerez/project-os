import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const PROFILE_TABS = ['info', 'email', 'password'] as const;

export type ProfileTab = (typeof PROFILE_TABS)[number];

function isProfileTab(value: string | null): value is ProfileTab {
    return PROFILE_TABS.includes(value as ProfileTab);
}

/** Opens the tab from `?tab=` (e.g. the redirect after confirming an email change). */
export function useProfileTab() {
    const page = usePage();
    const requested = new URLSearchParams(page.url.split('?')[1] ?? '').get('tab');

    return ref<string | number>(isProfileTab(requested) ? requested : 'info');
}
