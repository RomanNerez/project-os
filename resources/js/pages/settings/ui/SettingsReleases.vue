<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatReleaseDate, type Release, type ReleaseID } from '@/entities/release';
import { EmptyList } from '@/shared/ui';
import { useReleasePublish } from '../model/release-publish';
import ReleaseDeleteModal from './ReleaseDeleteModal.vue';
import ReleaseFormModal from './ReleaseFormModal.vue';
import ReleaseStatusTag from './ReleaseStatusTag.vue';

const props = defineProps<{
    releases: Release[];
}>();

const isFormOpen = ref(false);
const isDeleteOpen = ref(false);
const selectedReleaseId = ref<ReleaseID | null>(null);
const selectedRelease = computed(() => props.releases.find((release) => release.id === selectedReleaseId.value) ?? null);

const { form: publishForm, toggle: togglePublished } = useReleasePublish();

function openCreate(): void {
    selectedReleaseId.value = null;
    isFormOpen.value = true;
}

function openEdit(id: ReleaseID): void {
    selectedReleaseId.value = id;
    isFormOpen.value = true;
}

function openDelete(id: ReleaseID): void {
    selectedReleaseId.value = id;
    isDeleteOpen.value = true;
}

function clearSelection(): void {
    selectedReleaseId.value = null;
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold">Оновлення системи</h2>
                <p class="text-sm text-muted-color">
                    Опубліковані оновлення користувачі побачать у вікні «Що нового» під час наступного відкриття застосунку.
                </p>
            </div>
            <Button label="Нове оновлення" icon="pi pi-plus" @click="openCreate" />
        </div>

        <DataTable v-if="releases.length" :value="releases" data-key="id">
            <Column header="Версія" class="min-w-32">
                <template #body="{ data }">
                    <span class="font-medium">{{ data.version }}</span>
                </template>
            </Column>
            <Column header="Статус">
                <template #body="{ data }">
                    <ReleaseStatusTag :release="data" />
                </template>
            </Column>
            <Column header="Дата публікації">
                <template #body="{ data }">
                    <span v-if="data.published_at" class="text-sm">{{ formatReleaseDate(data.published_at) }}</span>
                    <span v-else class="text-sm text-muted-color">—</span>
                </template>
            </Column>
            <Column class="w-0">
                <template #body="{ data }">
                    <div class="flex justify-end gap-1">
                        <Button
                            :icon="data.published_at ? 'pi pi-eye-slash' : 'pi pi-send'"
                            :label="data.published_at ? 'Зняти з публікації' : 'Опублікувати'"
                            :severity="data.published_at ? 'secondary' : 'success'"
                            text
                            size="small"
                            class="whitespace-nowrap"
                            :disabled="publishForm.processing"
                            @click="togglePublished(data)"
                        />
                        <Button
                            icon="pi pi-pencil"
                            severity="secondary"
                            text
                            rounded
                            aria-label="Редагувати"
                            @click="openEdit(data.id)"
                        />
                        <Button
                            icon="pi pi-trash"
                            severity="danger"
                            text
                            rounded
                            aria-label="Видалити"
                            @click="openDelete(data.id)"
                        />
                    </div>
                </template>
            </Column>
        </DataTable>

        <EmptyList
            v-else
            icon-class="pi-megaphone"
            decription="Оновлень поки немає"
            button-label="Створити перше оновлення"
            @on-handler="openCreate"
        />

        <ReleaseFormModal
            v-model:visible="isFormOpen"
            :release="selectedRelease"
            @done="clearSelection"
            @cancel="clearSelection"
        />

        <ReleaseDeleteModal
            v-model:visible="isDeleteOpen"
            :release="selectedRelease"
            @done="clearSelection"
            @cancel="clearSelection"
        />
    </div>
</template>
