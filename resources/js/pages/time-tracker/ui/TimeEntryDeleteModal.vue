<script setup lang="ts">
import type { TimeEntryID } from '@/entities/time-entry';
import { ConfirmModal } from '@/shared/ui';
import { useDeleteTimeEntry } from '../model/useTimeTracker';

const props = defineProps<{
    projectId: number;
    timeEntryId: TimeEntryID;
    description: string;
}>();

const visible = defineModel<boolean>('visible', { required: true });

const { processing, destroy } = useDeleteTimeEntry();

function close(): void {
    visible.value = false;
}

function remove(): void {
    destroy(props.projectId, props.timeEntryId, { onSuccess: close });
}
</script>

<template>
    <ConfirmModal
        v-model:visible="visible"
        header="Видалити запис"
        icon="pi pi-exclamation-triangle"
        severity="danger"
        confirm-label="Видалити"
        :processing="processing"
        @confirm="remove"
        @cancel="close"
    >
        Ви впевнені, що хочете видалити запис
        <span class="font-semibold">«{{ description }}»</span>?
        Цю дію неможливо скасувати.
    </ConfirmModal>
</template>
