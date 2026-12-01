<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatReleaseDate } from '@/entities/release';
import { FormEditor } from '@/shared/ui';
import { useUnseenReleases } from '../model/unseen-releases';

const page = usePage();
const visible = ref(false);
const { releases, load, markSeen, processing } = useUnseenReleases();

async function open(): Promise<void> {
    if (visible.value || !page.props.auth.user?.has_unseen_releases) return;

    await load();
    visible.value = releases.value.length > 0;
}

async function acknowledge(): Promise<void> {
    if (await markSeen()) {
        visible.value = false;
    }
}

onMounted(open);
watch(() => page.props.auth.user?.has_unseen_releases, open);
</script>

<template>
    <Dialog
        v-model:visible="visible"
        modal
        header="Що нового"
        :closable="false"
        :style="{ width: '44rem' }"
        :breakpoints="{ '768px': '95vw' }"
    >
        <div class="flex max-h-[60vh] flex-col gap-6 overflow-y-auto">
            <section v-for="release in releases" :key="release.id" class="flex flex-col gap-2">
                <div class="flex flex-wrap items-baseline gap-2">
                    <h3 class="text-lg font-semibold">Версія {{ release.version }}</h3>
                    <span class="text-sm text-muted-color">{{ formatReleaseDate(release.published_at) }}</span>
                </div>
                <FormEditor :model-value="release.body" readonly />
            </section>
        </div>

        <template #footer>
            <Button type="button" label="Зрозуміло" :loading="processing" @click="acknowledge" />
        </template>
    </Dialog>
</template>
