<script setup lang="ts">
import { ProjectLayout, type BreadcrumbItem } from '@/widgets/project-layout';

defineProps<{
    title?: string;
    description?: string;
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <ProjectLayout :title="title" :description="description" :breadcrumbs="breadcrumbs">
        <slot></slot>
    </ProjectLayout>
</template>
