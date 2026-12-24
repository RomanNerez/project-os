import ProjectLayout from './ProjectLayout.vue';

const PROJECT_LAYOUT_PAGES = ['time-tracker'];

export function resolveLayout(name: string) {
    return PROJECT_LAYOUT_PAGES.includes(name) ? ProjectLayout : undefined;
}
