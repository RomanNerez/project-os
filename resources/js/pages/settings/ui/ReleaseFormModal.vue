<script setup lang="ts">
import { toRefs } from 'vue';
import type { Release } from '@/entities/release';
import { useReleaseForm } from '../model/release-form';
import { FormEditor, FormText } from '@/shared/ui';

const props = defineProps<{
    release: Release | null;
}>();

const emit = defineEmits<{
    done: [];
    cancel: [];
}>();

const { release } = toRefs(props);

const visible = defineModel<boolean>('visible', { required: true });

const { form, submit, reset } = useReleaseForm(release, () => {
    visible.value = false;
    emit('done');
    reset();
});

function cancel(): void {
    visible.value = false;
    reset();
    emit('cancel');
}
</script>

<template>
    <Dialog
        v-model:visible="visible"
        modal
        :header="release ? `Редагувати оновлення ${release.version}` : 'Нове оновлення'"
        :style="{ width: '48rem' }"
        :breakpoints="{ '768px': '95vw' }"
        @hide="reset"
    >
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <FormText
                v-model="form.version"
                autofocus
                fluid
                name="version"
                label="Версія"
                placeholder="Наприклад, 1.4.0"
                :message="form.errors.version"
            />

            <FormEditor
                v-model="form.body"
                name="body"
                label="Опис"
                placeholder="Що нового в цьому оновленні"
                :message="form.errors.body"
            />

            <button type="submit" class="hidden" />
        </form>

        <template #footer>
            <div class="mt-2 flex justify-end gap-2">
                <Button
                    type="button"
                    label="Скасувати"
                    severity="secondary"
                    text
                    :disabled="form.processing"
                    @click="cancel"
                />
                <Button
                    type="button"
                    :label="release ? 'Зберегти' : 'Створити чернетку'"
                    :loading="form.processing"
                    @click="submit"
                />
            </div>
        </template>
    </Dialog>
</template>
