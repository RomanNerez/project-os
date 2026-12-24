import type { IncludedData } from "@/shared/types";

export type TimeEntryID = number;

export interface TimeEntryTask {
    id: number;
    title: string;
}

export interface TimeEntry {
    id: TimeEntryID;
    user_id: number;
    description: string;
    started_at: string;
    stopped_at: string | null;
    duration: number | null;
    task: TimeEntryTask | null;
}

export interface TimeEntryIncludes<TUser> extends TimeEntry {
    user: IncludedData<TUser>;
}
