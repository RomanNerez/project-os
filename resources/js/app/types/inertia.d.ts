import type { BreadcrumbItem } from '@/shared/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        layoutProps: {
            title?: string;
            description?: string;
            breadcrumbs?: BreadcrumbItem[];
        };
    }
}

export {};
