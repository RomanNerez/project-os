<script setup lang="ts">
import { computed } from 'vue';
import type { Release } from '@/entities/release';
import { isReleasePublished } from '../model/release-publish';

const props = defineProps<{
    release: Pick<Release, 'published_at'>;
}>();

const published = computed(() => isReleasePublished(props.release));
</script>

<template>
    <Tag :value="published ? 'Опубліковано' : 'Чернетка'" :severity="published ? 'success' : 'secondary'" />
</template>
