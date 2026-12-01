<script setup lang="ts">
import { toRefs } from 'vue';
import { ConfirmModal } from '@/shared/ui';
import type { Release } from '@/entities/release';
import { useReleaseForm } from '../model/release-form';

const props = defineProps<{
    release: Release | null;
}>();

const { release } = toRefs(props);

const visible = defineModel<boolean>('visible', { required: true });
const emit = defineEmits<{
    done: [];
    cancel: [];
}>();

const { form, remove } = useReleaseForm(release, () => {
    visible.value = false;
    emit('done');
});

function cancel(): void {
    visible.value = false;
    emit('cancel');
}
</script>

<template>
    <ConfirmModal
        v-model:visible="visible"
        header="Видалити оновлення"
        icon="pi pi-exclamation-triangle"
        severity="danger"
        confirm-label="Видалити"
        :processing="form.processing"
        @confirm="remove"
        @cancel="cancel"
    >
        Ви впевнені, що хочете видалити оновлення
        <span class="font-semibold">{{ release?.version }}</span>?
        <template v-if="release?.published_at">Користувачі більше його не побачать.</template>
        Цю дію неможливо скасувати.
    </ConfirmModal>
</template>
