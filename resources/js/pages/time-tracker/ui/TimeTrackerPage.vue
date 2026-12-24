<script setup lang="ts">
import { computed } from 'vue';
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { projectRoutes, type Project } from '@/entities/project';
import type { TimeEntry } from '@/entities/time-entry';
import type { ServerData } from '@/shared/types';
import TimeTrackerForm from './TimeTrackerForm.vue';
import TimeEntryList from './TimeEntryList.vue';

interface Props {
    project: ServerData<Project>;
    entries:  ServerData<TimeEntry[]>;
    running: ServerData<TimeEntry> | null;
    serverTime: string;
}

const props = defineProps<Props>();

const project = computed(() => props.project.data);

const running = computed(() => props.running?.data ?? null);

setLayoutProps({
    title: 'Трекер часу',
    description: 'Запускайте таймер і дивіться, куди йде ваш час',
    breadcrumbs: [
        { label: 'Проєкти', href: projectRoutes.index() },
        { label: project.value.title, href: projectRoutes.show(project.value.id) },
        { label: 'Трекер часу' },
    ],
});
</script>

<template>
    <Head title="Трекер часу" />

    <div class="flex h-full flex-col gap-6">
        <TimeTrackerForm
            :running="running"
            :server-time="props.serverTime"
            :project-id="project.id"
        />

        <TimeEntryList :project-id="project.id" :entries="props.entries.data" />
    </div>
</template>
