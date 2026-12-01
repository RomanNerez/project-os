<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import type { Release } from '@/entities/release';
import { roleRoutes, type RolePermission, type WorkspaceRole } from '@/entities/role';
import type { User } from '@/entities/user';
import type { ServerData } from '@/shared/types';
import { SettingsPermissions } from '@/widgets/settings-permissions';
import { SettingsRoles } from '@/widgets/settings-roles';
import { WorkspaceLayout } from '@/widgets/workspace-layout';
import SettingsReleases from './SettingsReleases.vue';

type SettingsTabKey = 'roles' | 'permissions' | 'releases';

type SettingsPermission = keyof NonNullable<User['permissions']>;

/** Each tab is its own route, so a tab only loads its own data. */
const SETTINGS_TABS: { key: SettingsTabKey; label: string; icon: string; href: string; permission: SettingsPermission }[] = [
    { key: 'roles', label: 'Ролі', icon: 'pi pi-users', href: roleRoutes.index(), permission: 'manage_roles' },
    { key: 'permissions', label: 'Доступи', icon: 'pi pi-shield', href: roleRoutes.permissions(), permission: 'manage_roles' },
    { key: 'releases', label: 'Оновлення', icon: 'pi pi-megaphone', href: route('settings.releases.index'), permission: 'manage_releases' },
];

const props = defineProps<{
    tab: SettingsTabKey;
    roles?: ServerData<WorkspaceRole[]>;
    permissions?: RolePermission[];
    releases?: ServerData<Release[]>;
}>();

const page = usePage();

const tabs = computed(() => SETTINGS_TABS.filter((item) => !!page.props.auth.user?.permissions?.[item.permission]));

function openTab(key: string | number): void {
    const tab = tabs.value.find((item) => item.key === key);

    if (tab && tab.key !== props.tab) {
        router.visit(tab.href);
    }
}
</script>

<template>
    <Head title="Налаштування" />

    <WorkspaceLayout active="settings" description="Налаштування робочого простору">
        <div class="rounded-lg border border-[var(--p-content-border-color)] bg-[var(--p-content-background)] shadow-sm">
            <Tabs :value="tab" @update:value="openTab">
                <TabList>
                    <Tab v-for="item in tabs" :key="item.key" :value="item.key" class="flex items-center gap-2">
                        <i :class="item.icon" />
                        <span>{{ item.label }}</span>
                    </Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="roles">
                        <SettingsRoles v-if="tab === 'roles' && roles" :roles="roles.data" />
                    </TabPanel>
                    <TabPanel value="permissions">
                        <SettingsPermissions
                            v-if="tab === 'permissions' && roles && permissions"
                            :roles="roles.data"
                            :permissions="permissions"
                        />
                    </TabPanel>
                    <TabPanel value="releases">
                        <SettingsReleases v-if="tab === 'releases' && releases" :releases="releases.data" />
                    </TabPanel>
                </TabPanels>
            </Tabs>
        </div>
    </WorkspaceLayout>
</template>
