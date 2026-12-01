<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { UserProfile } from '@/entities/user';
import { ProfileInfoForm } from '@/features/profile-info-form';
import { ProfilePasswordForm } from '@/features/profile-password-form';
import { WorkspaceLayout } from '@/widgets/workspace-layout';
import { useProfileTab } from '../model/profile-tab';
import ProfileEmailForm from './ProfileEmailForm.vue';

defineProps<{
    user: { data: UserProfile };
    pending_email: string | null;
}>();

const activeTab = useProfileTab();
</script>

<template>
    <Head title="Профіль" />
    <WorkspaceLayout title="Профіль" description="Особисті дані та безпека облікового запису">
        <div class="rounded-lg border border-[var(--p-content-border-color)] bg-[var(--p-content-background)] shadow-sm">
            <Tabs v-model:value="activeTab">
                <TabList>
                    <Tab value="info" class="flex items-center gap-2">
                        <i class="pi pi-user" />
                        <span>Основна інформація</span>
                    </Tab>
                    <Tab value="email" class="flex items-center gap-2">
                        <i class="pi pi-envelope" />
                        <span>Email</span>
                    </Tab>
                    <Tab value="password" class="flex items-center gap-2">
                        <i class="pi pi-lock" />
                        <span>Пароль</span>
                    </Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="info">
                        <ProfileInfoForm :user="user.data" />
                    </TabPanel>
                    <TabPanel value="password">
                        <ProfilePasswordForm />
                    </TabPanel>
                    <TabPanel value="email">
                        <ProfileEmailForm :email="user.data.email" :pending-email="pending_email" />
                    </TabPanel>
                </TabPanels>
            </Tabs>
        </div>
    </WorkspaceLayout>
</template>
