<script setup lang="ts">
  import { computed, ref, watch } from 'vue';
  import Download from '@primeicons/vue/download';
  import Eye from '@primeicons/vue/eye';
  import FileIcon from '@primeicons/vue/file';
  import FilePdf from '@primeicons/vue/file-pdf';
  import Times from '@primeicons/vue/times';
  import { formatSize } from '@/shared/lib';

  const props = withDefaults(defineProps<{
    fileName: string;
    previewUrl: string;
    originUrl: string;
    mimeType: string;
    size: number;
    downloadUrl?: string;
    isUploaded?: boolean;
    removable?: boolean;
  }>(), {
    downloadUrl: undefined,
    isUploaded: true,
    removable: true
  });

  defineEmits(['onRemove']);

  // Only raster formats get a `preview` conversion; anything else (video, archives, svg, ...) shows an icon.
  const THUMBNAIL_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

  const hasPreviewError = ref(false);
  watch(() => props.previewUrl, () => { hasPreviewError.value = false; });

  const showThumbnail = computed(() => THUMBNAIL_MIME_TYPES.includes(props.mimeType) && !hasPreviewError.value);
  const isPdf = computed(() => props.mimeType === 'application/pdf');
</script>

<template>
    <div class="group relative rounded-lg overflow-hidden border border-surface-200 dark:border-surface-700">
        <img
            v-if="showThumbnail"
            :src="previewUrl"
            :alt="fileName"
            class="w-full h-32 object-cover"
            @error="hasPreviewError = true"
        />
        <div v-else class="w-full h-32 flex items-center justify-center bg-surface-100 dark:bg-surface-800 text-muted-color">
            <FilePdf v-if="isPdf" class="!w-10 !h-10" />
            <FileIcon v-else class="!w-10 !h-10" />
        </div>

        <div
            v-if="!isUploaded"
            class="absolute top-2 left-2 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider text-white bg-amber-500"
        >
            Очікує
        </div>

        <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity flex items-center justify-center gap-1">
            <Button
                as="a"
                :href="originUrl"
                target="_blank"
                rel="noopener"
                iconOnly
                rounded
                severity="secondary"
                aria-label="Переглянути"
                size="small"
            >
                <Eye />
            </Button>
            <Button
                v-if="downloadUrl"
                as="a"
                :href="downloadUrl"
                iconOnly
                rounded
                severity="secondary"
                aria-label="Скачати"
                size="small"
            >
                <Download />
            </Button>
            <Button
                v-if="removable"
                iconOnly
                rounded
                severity="danger"
                aria-label="Видалити"
                size="small"
                @click="$emit('onRemove')"
            >
                <Times />
            </Button>
        </div>

        <div class="p-2">
            <div class="text-xs font-medium truncate" :title="fileName">{{ fileName }}</div>
            <div class="text-xs text-muted-color">{{ formatSize(size) }}</div>
        </div>
    </div>
</template>
