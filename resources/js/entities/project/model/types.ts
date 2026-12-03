import type { IncludedData } from "@/shared/types";

export const PROJECT_STATUS = {
    DRAFT: 'draft',
    IN_PROGRESS: 'in_progress',
    ON_HOLD: 'on_hold',
    COMPLETED: 'completed',
    CANCELLED: 'cancelled',
} as const

export type ProjectStatus = typeof PROJECT_STATUS[keyof typeof PROJECT_STATUS];

export type ProjectID = number;
export type ProjectMemberID = number;

export interface ProjectPermissions {
    update: boolean;
    delete: boolean;
    manage_members: boolean;
    create_task: boolean;
    update_task: boolean;
    delete_task: boolean;
    manage_finances: boolean;
}

export interface Project {
    id: ProjectID;
    title: string;
    description: string;
    status: ProjectStatus;
    budget: number;
    active_until: string | null;
    permissions: ProjectPermissions;
}

export interface ProjectMember {
    id: ProjectMemberID;
    name: string;
    email: string;
    avatar_url: string | null;
    role: MemberRole;
    /** Present only for users who can manage members. */
    hourly_rate?: number | null;
}

export interface TaskStatusCounts {
    total: number;
    done: number;
}

export interface ProjectIncludes<TUser = null, TMembers = null, TTaskStatusCount = null> extends Project {
    user: IncludedData<TUser>;
    members: TMembers extends null ? null : IncludedData<TMembers>;
    task_status_counts: TTaskStatusCount extends null ? null : TaskStatusCounts;
}

export type ProjectDraft = Omit<Project, 'id' | 'permissions'>;

export interface ProjectFilters {
    title: string;
    status: ProjectStatus[];
}

export const emptyProjectFilters = (): ProjectFilters => ({
    title: '',
    status: [],
});

export const hasActiveProjectFilters = (filters: ProjectFilters): boolean =>
    filters.title !== '' || filters.status.length > 0;

export const isProjectStatus = (value: string): value is ProjectStatus =>
    (Object.values(PROJECT_STATUS) as string[]).includes(value);

export const STATUS_META: Record<ProjectStatus, { label: string; severity: 'secondary' | 'warn' | 'danger' }> = {
    draft: { label: 'Чернетка', severity: 'secondary' },
    in_progress: { label: 'У процесі', severity: 'warn' },
    on_hold: { label: 'На паузі', severity: 'danger' },
    completed: { label: 'Завершено', severity: 'danger' },
    cancelled: { label: 'Скасовано', severity: 'danger' },
};

export const STATUS_OPTIONS = (Object.keys(STATUS_META) as ProjectStatus[]).map((value) => ({
    value,
    label: STATUS_META[value].label,
}));

export const emptyProjectDraft = (): ProjectDraft => ({
    title: '',
    description: '',
    status: PROJECT_STATUS.DRAFT,
    budget: 0,
    active_until: null,
});

export const toDraft = (project: Project): ProjectDraft => ({
    title: project.title,
    description: project.description,
    status: project.status,
    budget: project.budget,
    active_until: project.active_until,
});

export const PROJECT_OWNER_ROLE = 'owner';

export const MEMEBER_ROLE = {
    ADMIN: 'admin',
    EXECUTOR: 'executor',
    CLIENT: 'client',
} as const;

export type MemberRole = typeof MEMEBER_ROLE[keyof typeof MEMEBER_ROLE];

export const getRoleLabel = (role?: string) => {
    switch (role) {
        case MEMEBER_ROLE.ADMIN: return 'Адміністратор';
        case MEMEBER_ROLE.EXECUTOR: return 'Виконавець';
        case MEMEBER_ROLE.CLIENT: return 'Клієнт';
        case PROJECT_OWNER_ROLE: return 'Власник';
        default: return 'Учасник';
    }
};

export const getRoleSeverity = (role?: string) => {
    switch (role) {
      case MEMEBER_ROLE.ADMIN: return 'warn';
      case MEMEBER_ROLE.CLIENT: return 'info';
      case PROJECT_OWNER_ROLE: return 'contrast';
      default: return 'secondary';
    }
};
