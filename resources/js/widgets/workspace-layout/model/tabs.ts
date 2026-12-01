import { eventRoutes } from '@/entities/event';
import { projectRoutes } from '@/entities/project';
import { roleRoutes } from '@/entities/role';
import { userRoutes, type User } from '@/entities/user';

export type WorkspaceTabKey = 'overview' | 'projects' | 'calendar' | 'team' | 'analytics' | 'settings';

export type WorkspacePermissions = NonNullable<User['permissions']>;

export type WorkspacePermission = keyof WorkspacePermissions;

export interface WorkspaceTab {
    key: WorkspaceTabKey;
    label: string;
    icon: string;
    /** Without it the tab stays disabled; a function picks the target from the user's permissions. */
    href?: string | ((permissions: Partial<WorkspacePermissions>) => string | undefined);
    /** The tab is shown when the user has any of them. */
    permission?: WorkspacePermission | WorkspacePermission[];
}

export const WORKSPACE_TABS: WorkspaceTab[] = [
    // { key: 'overview', label: 'Огляд', icon: 'pi pi-home' },
    { key: 'projects', label: 'Проєкти', icon: 'pi pi-folder', href: projectRoutes.index() },
    { key: 'calendar', label: 'Календар', icon: 'pi pi-calendar', href: eventRoutes.index() },
    { key: 'team', label: 'Команда', icon: 'pi pi-users', href: userRoutes.index(), permission: 'manage_users' },
    // { key: 'analytics', label: 'Аналітика', icon: 'pi pi-chart-bar' },
    {
        key: 'settings',
        label: 'Налаштування',
        icon: 'pi pi-cog',
        // Opens the first settings tab the user may see.
        href: (permissions) => permissions.manage_roles ? roleRoutes.index() : route('settings.releases.index'),
        permission: ['manage_roles', 'manage_releases'],
    },
];
